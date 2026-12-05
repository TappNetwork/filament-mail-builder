<?php

namespace Tapp\FilamentMailBuilder\Support;

class ThemeSchema
{
    /**
     * @return array<string, array{type: string, description: string}>
     */
    public static function definition(): array
    {
        return [
            'content_width' => [
                'type' => 'integer',
                'description' => 'Inner content width in pixels (typical email width is around 600).',
            ],
            'background_color' => [
                'type' => 'string',
                'description' => 'Outer email background color (hex).',
            ],
            'body_color' => [
                'type' => 'string',
                'description' => 'Inner content background color (hex).',
            ],
            'text_color' => [
                'type' => 'string',
                'description' => 'Primary text color (hex).',
            ],
            'muted_color' => [
                'type' => 'string',
                'description' => 'Muted / footer text color (hex).',
            ],
            'link_color' => [
                'type' => 'string',
                'description' => 'Default link color (hex).',
            ],
            'button_background' => [
                'type' => 'string',
                'description' => 'CTA button background color (hex).',
            ],
            'button_text' => [
                'type' => 'string',
                'description' => 'CTA button text color (hex).',
            ],
            'font_family' => [
                'type' => 'string',
                'description' => 'Email-safe font stack, e.g. Arial, Helvetica, sans-serif.',
            ],
            'font_size' => [
                'type' => 'integer',
                'description' => 'Base body font size in pixels.',
            ],
            'logo_url' => [
                'type' => 'string',
                'description' => 'Brand logo URL. Prefer absolute https; relative paths are resolved against APP_URL at render time. Empty string clears it.',
            ],
            'logo_alt' => [
                'type' => 'string',
                'description' => 'Alt text for the logo image.',
            ],
            'logo_width' => [
                'type' => 'integer',
                'description' => 'Logo width in pixels.',
            ],
            'footer_html' => [
                'type' => 'string',
                'description' => 'Brand footer HTML appended when the template has no footer block (supports {{ variables }}). Empty string clears it.',
            ],
        ];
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

            if ($type === 'integer') {
                if (! is_numeric($value)) {
                    $errors[] = "`{$key}` must be an integer.";

                    continue;
                }
                $normalized[$key] = (int) $value;
                if ($normalized[$key] < 1) {
                    $errors[] = "`{$key}` must be >= 1.";
                }

                continue;
            }

            if (! is_string($value) && ! is_numeric($value)) {
                $errors[] = "`{$key}` must be a string.";

                continue;
            }

            $normalized[$key] = (string) $value;

            if (str_ends_with($key, '_color') && $normalized[$key] !== '' && ! preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $normalized[$key])) {
                $errors[] = "`{$key}` must be a hex color like #fff or #ffffff.";
            }

            if ($key === 'logo_url' && $normalized[$key] !== '' && ! preg_match('#^https?://#i', $normalized[$key])) {
                $warnings[] = '`logo_url` is relative; the renderer will resolve it against APP_URL. Prefer an absolute https URL for email clients.';
            }

            if ($key === 'footer_html' && str_contains(strtolower($normalized[$key]), '<script')) {
                $errors[] = '`footer_html` contains disallowed markup.';
            }
        }

        if (isset($normalized['content_width']) && $normalized['content_width'] > 800) {
            $warnings[] = 'content_width above 800px is unusual for email clients.';
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'warnings' => $warnings,
            'theme' => $normalized,
        ];
    }

    public static function agentGuideMarkdown(): string
    {
        $lines = [
            '## Brand theme',
            '',
            'The brand theme is stored in the database and falls back to package config defaults. Use `get-theme`, `validate-theme`, `update-theme`, and `preview-theme`.',
            '',
            'Resolved theme keys:',
            '',
        ];

        foreach (self::definition() as $key => $meta) {
            $lines[] = "- `{$key}` ({$meta['type']}) — {$meta['description']}";
        }

        $lines[] = '';
        $lines[] = 'Logo is prepended when set. Relative `logo_url` values are resolved against APP_URL at render time; prefer absolute https for production email.';
        $lines[] = 'Brand `footer_html` is appended only when the template has no `footer` block (so the footer never appears twice). Prefer theme footer for shared brand copy, or a template footer block for per-template copy — not both.';
        $lines[] = 'Colors and fonts apply to all blocks.';
        $lines[] = '';

        return implode("\n", $lines);
    }
}
