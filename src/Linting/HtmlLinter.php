<?php

namespace Tapp\FilamentMailBuilder\Linting;

use DOMDocument;
use DOMElement;
use Tapp\FilamentMailBuilder\Rendering\ThemeTags;
use Tapp\FilamentMailBuilder\Rendering\UrlPolicy;
use Tapp\FilamentMailBuilder\Rendering\VariableInterpolator;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Support\ThemeSchema;
use Tapp\FilamentMailBuilder\Templates\TemplateDefinition;

/**
 * Rejects markup that email clients strip or that is unsafe to send, and warns about markup that renders badly.
 */
class HtmlLinter
{
    /**
     * Elements that email clients drop, or that run code or load remote documents.
     */
    public const FORBIDDEN_ELEMENTS = [
        'script', 'iframe', 'frame', 'frameset', 'form', 'input', 'button', 'select', 'textarea',
        'object', 'embed', 'applet', 'video', 'audio', 'link', 'base', 'svg',
    ];

    public function __construct(
        protected VariableInterpolator $interpolator = new VariableInterpolator,
        protected ?ThemeRepository $themes = null,
    ) {
        $this->themes ??= app(ThemeRepository::class);
    }

    public function lint(TemplateDefinition $definition, string $subject, string $html): LintResult
    {
        $errors = [];
        $warnings = [];

        if (trim($subject) === '') {
            $errors[] = 'Subject is empty.';
        }

        $maxBytes = (int) config('filament-mail-builder.lint.max_bytes', 100_000);

        if (strlen($html) > $maxBytes) {
            $errors[] = sprintf('HTML is %d bytes. Keep it under %d bytes; Gmail clips larger messages.', strlen($html), $maxBytes);
        }

        if (preg_match('/<html\b/i', $html) !== 1 || preg_match('/<body\b/i', $html) !== 1) {
            $errors[] = 'HTML must be a full document with <html> and <body> elements.';
        }

        if (str_contains($html, VariableInterpolator::HIGHLIGHT_ATTRIBUTE)) {
            $errors[] = 'The HTML contains preview highlight markup ('.VariableInterpolator::HIGHLIGHT_ATTRIBUTE.'). Save your source HTML with {{ variable }} tags, not a rendered preview.';
        }

        $this->lintThemeTags($subject, $html, $errors, $warnings);

        if ($this->interpolator->hasMalformedTag(ThemeTags::neutralize($subject."\n".$html))) {
            $errors[] = 'A {{ or }} is not part of a valid variable tag. Write variables as {{ name }}: letters, digits and underscores only, with exactly two braces.';
        }

        foreach ($this->undeclaredVariables($definition, $subject.' '.$html) as $name) {
            $errors[] = sprintf(
                'Variable {{ %s }} is not sent by the app for [%s]. Available: %s.',
                $name,
                $definition->key,
                implode(', ', array_keys($definition->variables)) ?: 'none',
            );
        }

        if (preg_match('/@import\b/i', $html) === 1) {
            $errors[] = 'CSS @import is not supported by email clients.';
        }

        if (preg_match('/expression\s*\(/i', $html) === 1) {
            $errors[] = 'CSS expression() is not allowed.';
        }

        if ($this->hasVariableOutsideQuotedValue($html)) {
            $errors[] = 'A variable sits in an unquoted attribute or inside a tag. Put it in a quoted value, like href="{{ action_url }}".';
        }

        $this->lintUrls($html, $errors, $warnings);
        $this->lintEventHandlers($html, $errors);

        $document = $this->parse($html);

        foreach ($document->getElementsByTagName('*') as $element) {
            /** @var DOMElement $element */
            $this->lintElement($element, $errors, $warnings);
        }

        if ($document->getElementsByTagName('table')->length === 0) {
            $warnings[] = 'No <table> found. Outlook ignores most CSS layout, so use tables for structure.';
        }

        if ($document->getElementsByTagName('title')->length === 0) {
            $warnings[] = 'Add a <title>; some clients show it in previews.';
        }

        if (preg_match('/(?<![-\w])(position|float)\s*:|display\s*:\s*(inline-)?(flex|grid)/i', $html) === 1) {
            $warnings[] = 'CSS position, float, flex or grid layout breaks in Outlook and some webmail. Use tables.';
        }

        $this->lintFooter($html, $errors, $warnings);

        return new LintResult(array_values(array_unique($errors)), array_values(array_unique($warnings)));
    }

    /**
     * Theme tags let saved HTML follow the brand theme instead of copying it.
     *
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    protected function lintThemeTags(string $subject, string $html, array &$errors, array &$warnings): void
    {
        $available = ThemeTags::available();

        foreach (ThemeTags::names($html) as $name) {
            if (! in_array($name, $available, true)) {
                $errors[] = sprintf('{{ theme.%s }} is not a theme tag. Available: %s.', $name, implode(', ', array_map(fn (string $tag): string => 'theme.'.$tag, $available)));
            }
        }

        if (ThemeTags::names($subject) !== []) {
            $errors[] = 'Theme tags only work in the HTML, not the subject.';
        }

        $blocks = implode('|', array_map('preg_quote', ThemeTags::blocks()));
        $blockTag = '\{\{\s*theme\.('.$blocks.')\s*\}\}';

        foreach ($this->tagsAsWritten($html) as $tag) {
            if (preg_match('/'.$blockTag.'/', $tag) === 1) {
                $errors[] = 'Theme block tags like {{ theme.footer }} and {{ theme.logo }} expand to markup, so they go in the body, not inside a tag.';

                break;
            }
        }

        if (preg_match('#<(style|title)\b[^>]*>(?:(?!</\1).)*'.$blockTag.'#is', $html) === 1) {
            $errors[] = 'Theme block tags like {{ theme.footer }} and {{ theme.logo }} expand to markup, so they cannot go in <style> or <title>.';
        }

        $theme = $this->themes->resolved();
        $found = [];

        foreach (ThemeSchema::tagKeys() as $key) {
            $value = strtolower(trim((string) ($theme[$key] ?? '')));

            if (str_starts_with($value, '#') && stripos($html, $value) !== false) {
                $found[$value][] = 'theme.'.$key;
            }
        }

        foreach ($found as $value => $tags) {
            $warnings[] = sprintf('The color %s is written into the HTML and matches %s. Use the theme tag so a theme change reaches this email.', $value, implode(' or ', $tags));
        }
    }

    /**
     * A footer from the theme belongs in the email as {{ theme.footer }}, so a footer change reaches mail that is already live.
     *
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    protected function lintFooter(string $html, array &$errors, array &$warnings): void
    {
        $footer = $this->requiredFooterText();

        if ($footer === '') {
            return;
        }

        $hasTag = in_array(ThemeTags::FOOTER, ThemeTags::names($html), true);
        $hasText = str_contains($this->normalizedText($html), $footer);

        if (! $hasTag && ! $hasText) {
            $errors[] = 'The brand footer is missing. Put {{ theme.footer }} where the footer goes. The app fills it from the brand theme, so footer changes reach live mail.';
        } elseif (! $hasTag) {
            $warnings[] = 'The footer text is typed into this email, so a footer change will not reach it. Replace it with {{ theme.footer }}.';
        } elseif ($hasText) {
            $warnings[] = 'The footer text appears here as well as in {{ theme.footer }}, so recipients would see it twice. Remove the typed copy.';
        }
    }

    /**
     * Whole tags as written, quoted values included.
     *
     * @return list<string>
     */
    protected function tagsAsWritten(string $html): array
    {
        preg_match_all('/<[a-zA-Z][^\s>\/]*(?:"[^"]*"|\'[^\']*\'|[^>"\'])*+>/', $html, $tags);

        return $tags[0];
    }

    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    protected function lintUrls(string $html, array &$errors, array &$warnings): void
    {
        foreach (UrlPolicy::attributes($html) as ['name' => $name, 'value' => $value]) {
            $scheme = UrlPolicy::scheme($value);

            if (! UrlPolicy::allows($value)) {
                $errors[] = "{$name} uses a {$scheme}: URL, which is not allowed. Use https, http, mailto or tel links, #anchors or relative paths.";
            } elseif ($name !== 'href' && $scheme === 'http') {
                $errors[] = "Insecure {$name} {$value}. Use https so clients load it.";
            } elseif ($name === 'href' && $scheme === 'http') {
                $warnings[] = "Link {$value} uses http. Prefer https.";
            }
        }
    }

    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    protected function lintElement(DOMElement $element, array &$errors, array &$warnings): void
    {
        $tag = strtolower($element->tagName);

        if (in_array($tag, self::FORBIDDEN_ELEMENTS, true)) {
            $errors[] = "<{$tag}> is not allowed in email HTML.";
        }

        if ($tag === 'style' && preg_match(VariableInterpolator::PATTERN, $element->textContent) === 1) {
            $errors[] = 'Variables are not allowed in <style> blocks. Escaping stops HTML injection, not CSS injection.';
        }

        if ($tag === 'meta' && strtolower($element->getAttribute('http-equiv')) === 'refresh') {
            $errors[] = '<meta http-equiv="refresh"> is not allowed.';
        }

        foreach ($element->attributes ?? [] as $attribute) {
            $name = strtolower($attribute->name);
            $value = trim($attribute->value);

            if (str_starts_with($name, 'on')) {
                $errors[] = "Event handler attribute {$name} is not allowed.";

                continue;
            }

            if ($name === 'style' && preg_match(VariableInterpolator::PATTERN, $value) === 1) {
                $errors[] = 'Variables are not allowed in a style attribute. Escaping stops HTML injection, not CSS injection.';
            }

        }

        if ($tag === 'img') {
            if (! $element->hasAttribute('alt')) {
                $warnings[] = 'Every <img> needs alt text; many clients block images by default.';
            }

            if (! $element->hasAttribute('width')) {
                $warnings[] = 'Give every <img> a width attribute; Outlook ignores CSS widths.';
            }
        }
    }

    /**
     * Tags as written in the source, with each quoted attribute value removed. What is left is tag names,
     * attribute names and unquoted values, which is where this parser and a browser can disagree.
     *
     * @return list<string>
     */
    protected function unquotedTagText(string $html): array
    {
        preg_match_all('/<[a-zA-Z][^\s>\/]*(?:"[^"]*"|\'[^\']*\'|[^>"\'])*+>/', $html, $tags);

        return array_map(fn (string $tag): string => (string) preg_replace('/"[^"]*"|\'[^\']*\'/', '', $tag), $tags[0]);
    }

    /**
     * Escaping protects text and quoted attribute values only. A variable in an unquoted attribute or in a
     * tag's attribute position could add attributes of its own.
     */
    protected function hasVariableOutsideQuotedValue(string $html): bool
    {
        foreach ($this->unquotedTagText($html) as $tag) {
            if (preg_match(VariableInterpolator::PATTERN, $tag) === 1 || preg_match(ThemeTags::PATTERN, $tag) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $errors
     */
    protected function lintEventHandlers(string $html, array &$errors): void
    {
        foreach ($this->unquotedTagText($html) as $tag) {
            if (preg_match('/(?<![\w-])(on[a-z]+)\s*=/i', $tag, $handler) === 1) {
                $errors[] = 'Event handler attribute '.strtolower($handler[1]).' is not allowed.';
            }
        }
    }

    /**
     * @return list<string>
     */
    protected function undeclaredVariables(TemplateDefinition $definition, string $content): array
    {
        return array_values(array_filter(
            $this->interpolator->names($content),
            fn (string $name): bool => ! $definition->declares($name),
        ));
    }

    protected function parse(string $html): DOMDocument
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $document;
    }

    protected function requiredFooterText(): string
    {
        return $this->normalizedText((string) ($this->themes->resolved()['footer_html'] ?? ''));
    }

    protected function normalizedText(string $html): string
    {
        $text = (string) preg_replace('#<(head|style|script)\b[^>]*>.*?</\1>#is', ' ', $html);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return mb_strtolower(trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text)));
    }
}
