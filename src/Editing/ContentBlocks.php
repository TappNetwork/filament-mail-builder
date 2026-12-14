<?php

namespace Tapp\FilamentMailBuilder\Editing;

/**
 * Finds the content list of an agent's email and writes an edited list back. The list is the longest run of sibling
 * headings, paragraphs and buttons (a table holding one link) in the element around the first heading or paragraph.
 * Anything else, such as the logo, footer or a block with theme tags, breaks the run and stays where it is.
 *
 * Blocks keep their own bytes and the whitespace before them while they stay in their original order and text, so a
 * save that changes nothing leaves the source byte-identical. Moved and new blocks are joined with the template's
 * usual separator.
 *
 * A button table has no bottom margin, so a moved or new block after a button gets a spacer table as tall as the
 * template's paragraph gap. The spacer belongs to the whitespace before the next block, so it is found again on the
 * next edit and dropped when that block moves away from the button.
 */
final class ContentBlocks
{
    private const SPACER = '<table role="presentation" data-mb-spacer="" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="height:{px}px;line-height:{px}px;font-size:{px}px;">&nbsp;</td></tr></table>';

    private const TEXT_TAGS = ['p' => BlockKind::Paragraph, 'h1' => BlockKind::Heading, 'h2' => BlockKind::Heading, 'h3' => BlockKind::Heading, 'h4' => BlockKind::Heading, 'h5' => BlockKind::Heading, 'h6' => BlockKind::Heading];

    public static function find(string $html): ?ContentBlockList
    {
        if (preg_match('/\sdata-mb-editable\s*=/i', $html)) {
            return null;
        }

        $elements = TextRegions::elements($html);
        $first = null;
        foreach ($elements as $el) {
            if ($el['body'] && isset(self::TEXT_TAGS[$el['name']]) && self::isPlainText($html, $el) && ($first === null || $el['outerStart'] < $first['outerStart'])) {
                $first = $el;
            }
        }

        if ($first === null) {
            return null;
        }

        $container = null;
        foreach ($elements as $el) {
            if ($el['start'] <= $first['outerStart'] && $el['end'] >= $first['outerEnd'] && ($container === null || $el['start'] > $container['start'])) {
                $container = $el;
            }
        }

        if ($container === null) {
            return null;
        }

        $children = array_values(array_filter($elements, fn (array $el): bool => $el['outerStart'] >= $container['start'] && $el['outerEnd'] <= $container['end']));
        $children = array_values(array_filter($children, function (array $el) use ($children): bool {
            foreach ($children as $other) {
                if ($other !== $el && $other['outerStart'] <= $el['outerStart'] && $other['outerEnd'] >= $el['outerEnd']) {
                    return false;
                }
            }

            return true;
        }));
        usort($children, fn (array $a, array $b): int => $a['outerStart'] <=> $b['outerStart']);

        $runs = [];
        $run = [];
        $cursor = $container['start'];
        $leadStart = $cursor;
        foreach ($children as $child) {
            $gap = substr($html, $cursor, $child['outerStart'] - $cursor);
            $cursor = $child['outerEnd'];

            if (trim($gap) === '' && $run !== [] && $child['name'] === 'table' && preg_match('/^<table\b[^>]*\sdata-mb-spacer\b/i', substr($html, $child['outerStart'], 200))) {
                continue;
            }

            $lead = substr($html, $leadStart, $child['outerStart'] - $leadStart);
            $leadStart = $cursor;
            $block = trim(self::withoutSpacers($lead)) === '' ? self::block($html, $elements, $child, $lead) : null;

            if ($block === null) {
                $runs[] = $run;
                $run = [];

                continue;
            }

            $run[] = [$block, $child['outerStart'] - strlen($lead), $child['outerEnd']];
        }
        $runs[] = $run;

        usort($runs, fn (array $a, array $b): int => count($b) <=> count($a));
        $best = $runs[0];

        if ($best === []) {
            return null;
        }

        $blocks = array_map(fn (array $entry): ContentBlock => $entry[0], $best);

        $paragraph = array_values(array_filter($blocks, fn (ContentBlock $b): bool => $b->kind === BlockKind::Paragraph))[0] ?? BlockKind::Paragraph->fallback();

        return new ContentBlockList($best[0][1], $best[count($best) - 1][2], $blocks, self::withoutSpacers(($blocks[1] ?? $blocks[0])->lead), str_replace('{px}', (string) self::bottomMargin($paragraph->before), self::SPACER));
    }

    /**
     * @param  list<array{kind: BlockKind, source: int|null, text: string|null, href: string|null}>  $items
     * @param  list<string>  $variables
     */
    public static function apply(string $html, ContentBlockList $list, array $items, array $variables): string
    {
        $out = '';
        $previous = -1;
        $afterButton = false;

        foreach ($items as $item) {
            $source = $item['source'] !== null && isset($list->blocks[$item['source']]) && $list->blocks[$item['source']]->kind === $item['kind'] ? $item['source'] : null;
            $block = $source === null ? $list->shellFor($item['kind']) : $list->blocks[$source];

            $text = TextRegions::fromEditor((string) $item['text'], $variables, $block->allowsLinks());
            $href = $item['kind'] === BlockKind::Button ? self::href((string) $item['href'], $variables) : null;

            $sameText = $source !== null && $text === TextRegions::fromEditor(TextRegions::toEditor($block->text, $variables), $variables, $block->allowsLinks());
            $sameHref = $source !== null && ($block->href === null || trim((string) $item['href']) === $block->link());

            $lead = match (true) {
                $source !== null && $source === $previous + 1 => $block->lead,
                $afterButton => $list->separator.$list->spacer.$list->separator,
                default => $list->separator,
            };
            $body = match (true) {
                $sameText && $sameHref => substr($block->raw, strlen($block->lead)),
                default => $block->render($sameText ? $block->text : $text, $block->href === null && $item['kind'] !== BlockKind::Button ? null : ($sameHref ? $block->href : htmlspecialchars($href ?? '#', ENT_QUOTES | ENT_HTML5, 'UTF-8'))),
            };

            $out .= $lead.$body;
            $previous = $source ?? -2;
            $afterButton = $item['kind'] === BlockKind::Button;
        }

        return substr_replace($html, $out, $list->start, $list->end - $list->start);
    }

    /**
     * A button link: an http(s) address or exactly one declared variable. Null when it is neither.
     *
     * @param  list<string>  $variables
     */
    public static function href(string $input, array $variables): ?string
    {
        $input = trim($input);

        if (preg_match('/^\{\{\s*([A-Za-z_][A-Za-z0-9_]*)\s*\}\}$/', $input, $m)) {
            return in_array($m[1], $variables, true) ? '{{ '.$m[1].' }}' : null;
        }

        return preg_match('/^https?:\/\/[^\s<>"\'`{}]+$/i', $input) ? $input : null;
    }

    private static function withoutSpacers(string $lead): string
    {
        return (string) preg_replace('/<table\b[^>]*\sdata-mb-spacer\b.*?<\/table>/is', '', $lead);
    }

    /** The bottom margin of a paragraph's inline style in px, or 16 when it has none. */
    private static function bottomMargin(string $openTag): int
    {
        if (preg_match('/margin-bottom\s*:\s*(\d+)px/i', $openTag, $m)) {
            return (int) $m[1];
        }

        if (preg_match('/[;"\s]margin\s*:\s*([^;"]+)/i', $openTag, $m)) {
            $values = preg_split('/\s+/', trim($m[1])) ?: [];
            $bottom = $values[2] ?? $values[0] ?? '';

            if (preg_match('/^(\d+)px$/', $bottom, $px)) {
                return (int) $px[1];
            }

            if ($bottom === '0') {
                return 0;
            }
        }

        return 16;
    }

    /**
     * @param  array{name: string, start: int, end: int, outerStart: int, outerEnd: int, block: bool, body: bool, marker: string|null}  $el
     */
    private static function isPlainText(string $html, array $el): bool
    {
        $inner = substr($html, $el['start'], $el['end'] - $el['start']);

        return ! $el['block'] && ! preg_match('/\{\{\s*theme\./', $inner);
    }

    /**
     * @param  list<array{name: string, start: int, end: int, outerStart: int, outerEnd: int, block: bool, body: bool, marker: string|null}>  $elements
     * @param  array{name: string, start: int, end: int, outerStart: int, outerEnd: int, block: bool, body: bool, marker: string|null}  $el
     */
    private static function block(string $html, array $elements, array $el, string $lead): ?ContentBlock
    {
        $raw = $lead.substr($html, $el['outerStart'], $el['outerEnd'] - $el['outerStart']);

        if (isset(self::TEXT_TAGS[$el['name']])) {
            return self::isPlainText($html, $el)
                ? new ContentBlock(self::TEXT_TAGS[$el['name']], $lead, $raw, substr($html, $el['outerStart'], $el['start'] - $el['outerStart']), null, '', substr($html, $el['start'], $el['end'] - $el['start']), substr($html, $el['end'], $el['outerEnd'] - $el['end']))
                : null;
        }

        if ($el['name'] !== 'table') {
            return null;
        }

        $links = array_values(array_filter($elements, fn (array $a): bool => $a['name'] === 'a' && $a['outerStart'] > $el['start'] && $a['outerEnd'] <= $el['end']));

        if (count($links) !== 1 || ! self::isPlainText($html, $links[0])) {
            return null;
        }

        $a = $links[0];
        $outside = substr($html, $el['start'], $a['outerStart'] - $el['start']).substr($html, $a['outerEnd'], $el['end'] - $a['outerEnd']);
        $tag = substr($html, $a['outerStart'], $a['start'] - $a['outerStart']);

        if (trim(html_entity_decode(strip_tags($outside), ENT_QUOTES | ENT_HTML5, 'UTF-8')) !== '' || ! preg_match('/\shref\s*=\s*"([^"]*)"/i', $tag, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $hrefStart = $a['outerStart'] + $m[1][1];
        $hrefEnd = $hrefStart + strlen($m[1][0]);

        return new ContentBlock(
            BlockKind::Button,
            $lead,
            $raw,
            substr($html, $el['outerStart'], $hrefStart - $el['outerStart']),
            $m[1][0],
            substr($html, $hrefEnd, $a['start'] - $hrefEnd),
            substr($html, $a['start'], $a['end'] - $a['start']),
            substr($html, $a['end'], $el['outerEnd'] - $a['end']),
        );
    }
}
