<?php

namespace Tapp\FilamentMailBuilder\Support;

use Tapp\FilamentMailBuilder\Linting\HtmlLinter;

class ThemeSchema
{
    /**
     * The one place theme rules live. The admin form and save-theme-tool both read them, and ThemeRepository::replace()
     * enforces them for both.
     *
     * @return array<string, array{type: string, description: string, required?: bool, hex?: bool, tag?: bool, min?: int, max?: int}>
     */
    public static function definition(): array
    {
        return [
            'content_width' => [
                'type' => 'integer',
                'description' => 'Inner content width in pixels (typical email width is around 600).',
                'required' => true,
                'min' => 1,
                'max' => 800,
                'tag' => true,
            ],
            'background_color' => [
                'type' => 'string',
                'description' => 'Outer email background color (hex).',
                'required' => true,
                'hex' => true,
                'tag' => true,
            ],
            'body_color' => [
                'type' => 'string',
                'description' => 'Inner content background color (hex).',
                'required' => true,
                'hex' => true,
                'tag' => true,
            ],
            'text_color' => [
                'type' => 'string',
                'description' => 'Primary text color (hex).',
                'required' => true,
                'hex' => true,
                'tag' => true,
            ],
            'muted_color' => [
                'type' => 'string',
                'description' => 'Muted / footer text color (hex).',
                'required' => true,
                'hex' => true,
                'tag' => true,
            ],
            'link_color' => [
                'type' => 'string',
                'description' => 'Default link color (hex).',
                'required' => true,
                'hex' => true,
                'tag' => true,
            ],
            'button_background' => [
                'type' => 'string',
                'description' => 'CTA button background color (hex).',
                'required' => true,
                'hex' => true,
                'tag' => true,
            ],
            'button_text' => [
                'type' => 'string',
                'description' => 'CTA button text color (hex).',
                'required' => true,
                'hex' => true,
                'tag' => true,
            ],
            'font_family' => [
                'type' => 'string',
                'description' => 'Email-safe font stack, e.g. Arial, Helvetica, sans-serif.',
                'required' => true,
                'tag' => true,
            ],
            'font_size' => [
                'type' => 'integer',
                'description' => 'Base body font size in pixels.',
                'required' => true,
                'min' => 1,
                'max' => 32,
                'tag' => true,
            ],
            'logo_url' => [
                'type' => 'string',
                'description' => 'Brand logo URL for agents to use. Use an absolute https URL. Empty string clears it.',
            ],
            'logo_alt' => [
                'type' => 'string',
                'description' => 'Alt text for the logo image.',
            ],
            'logo_width' => [
                'type' => 'integer',
                'description' => 'Logo width in pixels.',
                'min' => 1,
                'max' => 600,
                'tag' => true,
            ],
            'footer_html' => [
                'type' => 'string',
                'description' => 'Footer HTML. Templates show it with {{ theme.footer }}, so a change reaches live email. No scripts, forms, styles or event handlers. Empty string turns the footer off.',
            ],
        ];
    }

    /**
     * Fields a template can use as `{{ theme.name }}`. Every one is validated to be safe inside an attribute or a style
     * value. The logo URL, logo alt and footer are only reachable through the `logo` and `footer` block tags.
     *
     * @return list<string>
     */
    public static function tagKeys(): array
    {
        return array_keys(array_filter(self::definition(), fn (array $field): bool => $field['tag'] ?? false));
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::definition());
    }

    /**
     * @param  array<string, mixed>  $theme
     * @return array{valid: bool, errors: list<string>, warnings: list<string>, theme: array<string, mixed>}
     */
    public static function validate(array $theme): array
    {
        $errors = [];
        $warnings = [];
        $normalized = [];
        $allowed = self::definition();

        foreach ($theme as $key => $value) {
            if (! is_string($key) || ! isset($allowed[$key])) {
                $errors[] = "Unknown theme key `{$key}`.";

                continue;
            }

            $type = $allowed[$key]['type'];

            // Filament sends empty fields as null. An empty optional field clears it; an empty required one is an error.
            if ($value === null || $value === '') {
                if ($allowed[$key]['required'] ?? false) {
                    $errors[] = "`{$key}` is required.";
                } elseif ($type === 'string') {
                    $normalized[$key] = '';
                }

                continue;
            }

            if ($type === 'integer') {
                if (! is_numeric($value)) {
                    $errors[] = "`{$key}` must be an integer.";

                    continue;
                }
                $normalized[$key] = (int) $value;
                $min = $allowed[$key]['min'] ?? 1;
                $max = $allowed[$key]['max'] ?? null;

                if ($normalized[$key] < $min) {
                    $errors[] = "`{$key}` must be >= {$min}.";
                }

                if ($max !== null && $normalized[$key] > $max) {
                    $errors[] = "`{$key}` must be <= {$max}.";
                }

                continue;
            }

            if (! is_string($value) && ! is_numeric($value)) {
                $errors[] = "`{$key}` must be a string.";

                continue;
            }

            $normalized[$key] = (string) $value;

            if (str_contains($normalized[$key], '{{') || str_contains($normalized[$key], '}}')) {
                $errors[] = "`{$key}` must not contain {{ or }}.";

                continue;
            }

            if (($allowed[$key]['required'] ?? false) && trim($normalized[$key]) === '') {
                $errors[] = "`{$key}` is required.";

                continue;
            }

            if (($allowed[$key]['hex'] ?? false) && ! preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $normalized[$key])) {
                $errors[] = "`{$key}` must be a hex color like #fff or #ffffff.";
            }

            if ($key === 'logo_url' && $normalized[$key] !== '' && ! preg_match('#^https?://#i', $normalized[$key])) {
                $warnings[] = '`logo_url` is relative. Email clients need an absolute https URL.';
            }

            if ($key === 'font_family' && ! preg_match('/^[A-Za-z0-9 ,\'"._-]+$/', $normalized[$key])) {
                $errors[] = '`font_family` may only use letters, digits, spaces and , . _ - \' ".';
            }

            if ($key === 'footer_html' && self::unsafeMarkup($normalized[$key])) {
                $errors[] = '`footer_html` contains disallowed markup.';
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'warnings' => $warnings,
            'theme' => $normalized,
        ];
    }

    /**
     * The footer goes into every email unescaped, so it gets the same bans as a template: forbidden elements,
     * event handlers and javascript: URLs.
     */
    protected static function unsafeMarkup(string $html): bool
    {
        $elements = implode('|', array_map('preg_quote', HtmlLinter::FORBIDDEN_ELEMENTS));

        return preg_match('/<\s*\/?\s*('.$elements.'|style|meta)\b/i', $html) === 1
            || preg_match('/(?<![\w-])on[a-z]+\s*=/i', $html) === 1
            || preg_match('/(java|vb)script\s*:/i', $html) === 1;
    }
}
