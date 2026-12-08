<?php

namespace Tapp\FilamentMailBuilder\Linting;

use DOMDocument;
use DOMElement;
use Tapp\FilamentMailBuilder\Rendering\VariableInterpolator;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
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

    public const URL_ATTRIBUTES = ['href', 'src', 'background', 'action', 'poster'];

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

        $footer = $this->requiredFooterText();

        if ($footer !== '' && ! str_contains($this->normalizedText($html), $footer)) {
            $errors[] = 'The required brand footer is missing. Copy required_footer_html from get-guide into the email.';
        }

        return new LintResult(array_values(array_unique($errors)), array_values(array_unique($warnings)));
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

            if (! in_array($name, self::URL_ATTRIBUTES, true)) {
                continue;
            }

            if (preg_match('/^\s*(javascript|vbscript|data):/i', $value, $scheme) === 1) {
                $errors[] = "{$name} uses a {$scheme[1]}: URL, which is not allowed. Use https URLs.";
            } elseif ($name !== 'href' && preg_match('#^http://#i', $value) === 1) {
                $errors[] = "Insecure {$name} {$value}. Use https so clients load it.";
            } elseif ($name === 'href' && preg_match('#^http://#i', $value) === 1) {
                $warnings[] = "Link {$value} uses http. Prefer https.";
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
