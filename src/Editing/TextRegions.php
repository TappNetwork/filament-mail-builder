<?php

namespace Tapp\FilamentMailBuilder\Editing;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Lets people edit the text of an agent's email without touching its layout. Regions are found by scanning tags in
 * the source and remembering byte offsets, so a save splices new text between an element's tags and every other byte
 * stays exactly as the agent wrote it. Parsing and re-serializing the whole document would reformat it.
 *
 * Editable text comes from elements marked data-mb-editable="name" when the template has any, otherwise from every
 * text-only block (p, h1-h6, li, td, th, div, a) that holds no theme tags.
 */
final class TextRegions
{
    private const BLOCKS = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'td', 'th', 'div', 'a'];

    private const INLINE = ['strong', 'b', 'em', 'i', 'a', 'br', 'span', 'u', 'small', 'sup', 'sub'];

    private const VOID = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];

    private const LABELS = ['p' => 'Paragraph', 'li' => 'List item', 'a' => 'Button or link label', 'td' => 'Text', 'th' => 'Text', 'div' => 'Text'];

    private const VARIABLE = '/\{\{\s*([A-Za-z_][A-Za-z0-9_]*)\s*\}\}/';

    /**
     * @return list<TextRegion>
     */
    public static function find(string $html): array
    {
        $elements = self::elements($html);
        $marked = array_values(array_filter($elements, fn (array $el): bool => $el['marker'] !== null));

        $regions = $marked !== []
            ? array_values(array_filter($marked, fn (array $el): bool => ! $el['block']))
            : self::fallback($html, $elements);

        usort($regions, fn (array $a, array $b): int => $a['start'] <=> $b['start']);

        $counts = [];
        $result = [];
        foreach ($regions as $el) {
            $counts[$el['name']] = ($counts[$el['name']] ?? 0) + 1;
            $key = $el['marker'] ?? $el['name'].'-'.$counts[$el['name']];
            $label = $el['marker'] !== null
                ? ucfirst(str_replace(['-', '_'], ' ', $el['marker']))
                : (str_starts_with($el['name'], 'h') && $el['name'] !== 'h' ? 'Heading' : self::LABELS[$el['name']]).' '.$counts[$el['name']];

            $result[] = new TextRegion($key, $label, $el['name'], $el['start'], $el['end'], substr($html, $el['start'], $el['end'] - $el['start']));
        }

        return $result;
    }

    /**
     * Writes edited text back. Only regions whose text really changed are spliced, so an editor that reformats
     * untouched text cannot change the source.
     *
     * @param  list<TextRegion>  $regions
     * @param  array<string, string|null>  $edits  editor HTML by region key
     * @param  list<string>  $variables
     */
    public static function apply(string $html, array $regions, array $edits, array $variables): string
    {
        foreach (array_reverse($regions) as $region) {
            if (! array_key_exists($region->key, $edits)) {
                continue;
            }

            $new = self::fromEditor((string) $edits[$region->key], $variables, $region->allowsLinks());
            $old = self::fromEditor(self::toEditor($region->inner, $variables), $variables, $region->allowsLinks());

            if ($new !== $old) {
                $html = substr_replace($html, $new, $region->start, $region->end - $region->start);
            }
        }

        return $html;
    }

    /**
     * Source text to editor HTML: known variables become RichEditor merge-tag chips. The text is wrapped in a
     * paragraph because the editor's server-side parser only adds one when libxml is old. With libxml 2.14 and
     * later bare text becomes a document with text at its root, which the editor cannot edit.
     *
     * @param  list<string>  $variables
     */
    public static function toEditor(string $inner, array $variables): string
    {
        $chips = (string) preg_replace_callback(self::VARIABLE, fn (array $m): string => in_array($m[1], $variables, true)
            ? '<span data-type="mergeTag" data-id="'.$m[1].'"></span>'
            : $m[0], $inner);

        return '<p>'.$chips.'</p>';
    }

    /**
     * Editor HTML to template source. Keeps text, bold, italic, line breaks, safe links and chips for declared
     * variables. Every other tag and attribute is dropped, and text is escaped.
     *
     * @param  list<string>  $variables
     */
    public static function fromEditor(string $editorHtml, array $variables, bool $allowLinks = true): string
    {
        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div>'.$editorHtml.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementsByTagName('div')->item(0);
        $out = $root ? self::children($root, $variables, $allowLinks) : '';

        $out = (string) preg_replace('/^(\s|<br>)+|(\s|<br>)+$/', '', $out);

        return (string) preg_replace('/ {2,}/', ' ', $out);
    }

    /**
     * @param  list<string>  $variables
     */
    private static function children(DOMNode $node, array $variables, bool $allowLinks): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $out .= htmlspecialchars((string) preg_replace('/[ \t\r\n]+/', ' ', $child->data), ENT_NOQUOTES | ENT_HTML5, 'UTF-8');

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'template', 'title', 'noscript', 'svg', 'math'], true)) {
                continue;
            }

            if ($tag === 'span' && $child->getAttribute('data-type') === 'mergeTag') {
                $id = $child->getAttribute('data-id');
                $out .= in_array($id, $variables, true) ? '{{ '.$id.' }}' : '';

                continue;
            }

            $inner = self::children($child, $variables, $allowLinks && $tag !== 'a');

            $out .= match (true) {
                in_array($tag, ['strong', 'b'], true) => $inner === '' ? '' : "<strong>{$inner}</strong>",
                in_array($tag, ['em', 'i'], true) => $inner === '' ? '' : "<em>{$inner}</em>",
                $tag === 'br' => '<br>',
                $tag === 'a' => $allowLinks && ($href = self::safeHref($child->getAttribute('href'), $variables)) !== null
                    ? '<a href="'.htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8').'">'.$inner.'</a>'
                    : $inner,
                in_array($tag, ['p', 'div', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote'], true) => ($out === '' || str_ends_with($out, '<br>') ? '' : '<br>').$inner,
                default => $inner,
            };
        }

        return $out;
    }

    /**
     * @param  list<string>  $variables
     */
    private static function safeHref(string $href, array $variables): ?string
    {
        $href = trim($href);

        if (preg_match('/^\{\{\s*([A-Za-z_][A-Za-z0-9_]*)\s*\}\}$/', $href, $m)) {
            return in_array($m[1], $variables, true) ? '{{ '.$m[1].' }}' : null;
        }

        return preg_match('/^(https?:\/\/|mailto:|tel:)[^\s<>"\'`]+$/i', $href) ? $href : null;
    }

    /**
     * Every element with its inner byte range, whether it holds a non-inline tag, and its marker.
     *
     * @return list<array{name: string, start: int, end: int, outerStart: int, outerEnd: int, block: bool, body: bool, marker: string|null}>
     */
    private static function elements(string $html): array
    {
        preg_match_all('/<!--.*?-->|<(\/?)([a-zA-Z][a-zA-Z0-9]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/s', $html, $tokens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $stack = [];
        $done = [];
        $inBody = false;

        foreach ($tokens as $token) {
            if (! isset($token[2]) || $token[2][0] === '') {
                foreach ($stack as $i => $open) {
                    $stack[$i]['block'] = true;
                }

                continue;
            }

            $name = strtolower($token[2][0]);
            $offset = $token[0][1];
            $length = strlen($token[0][0]);

            if ($token[1][0] !== '/') {
                $inBody = $inBody || $name === 'body';

                if (! in_array($name, self::INLINE, true)) {
                    foreach ($stack as $i => $open) {
                        $stack[$i]['block'] = true;
                    }
                }

                if (in_array($name, self::VOID, true) || str_ends_with(rtrim($token[3][0]), '/')) {
                    continue;
                }

                $marker = preg_match('/\sdata-mb-editable\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $token[3][0], $m) ? ($m[1] !== '' ? $m[1] : ($m[2] ?? '')) : null;

                $stack[] = ['name' => $name, 'outerStart' => $offset, 'start' => $offset + $length, 'block' => false, 'body' => $inBody, 'marker' => $marker === '' ? null : $marker];

                continue;
            }

            for ($i = count($stack) - 1; $i >= 0 && $stack[$i]['name'] !== $name; $i--);

            if ($i < 0) {
                continue;
            }

            $element = $stack[$i];
            $stack = array_slice($stack, 0, $i);
            $done[] = [...$element, 'end' => $offset, 'outerEnd' => $offset + $length];
        }

        return $done;
    }

    /**
     * Text-only blocks with visible text and no theme tags. When one contains another, the outer one wins, unless
     * the outer one is only a wrapper around the inner one (a button cell around its link), so the link keeps its
     * attributes and only its label is edited.
     *
     * @param  list<array{name: string, start: int, end: int, outerStart: int, outerEnd: int, block: bool, body: bool, marker: string|null}>  $elements
     * @return list<array{name: string, start: int, end: int, outerStart: int, outerEnd: int, block: bool, body: bool, marker: string|null}>
     */
    private static function fallback(string $html, array $elements): array
    {
        $candidates = array_values(array_filter($elements, function (array $el) use ($html): bool {
            $inner = substr($html, $el['start'], $el['end'] - $el['start']);

            return $el['body'] && ! $el['block'] && in_array($el['name'], self::BLOCKS, true)
                && ! preg_match('/\{\{\s*theme\./', $inner)
                && trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8')) !== '';
        }));

        $drop = [];
        foreach ($candidates as $o => $outer) {
            foreach ($candidates as $i => $inner) {
                if ($o === $i || $inner['outerStart'] < $outer['start'] || $inner['outerEnd'] > $outer['end']) {
                    continue;
                }

                $wrapper = trim(substr($html, $outer['start'], $outer['end'] - $outer['start'])) === substr($html, $inner['outerStart'], $inner['outerEnd'] - $inner['outerStart']);
                $drop[$wrapper ? $o : $i] = true;
            }
        }

        return array_values(array_diff_key($candidates, $drop));
    }
}
