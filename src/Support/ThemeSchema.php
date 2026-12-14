<?php

namespace Tapp\FilamentMailBuilder\Support;

class ThemeSchema
{
    /**
     * The one place theme rules live. The admin form and save-theme-tool both read them, and ThemeRepository::replace()
     * enforces them for both.
     *
     * @return array<string, array{type: string, description: string, required?: bool, hex?: bool, min?: int, max?: int}>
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
            ],
            'background_color' => [
                'type' => 'string',
                'description' => 'Outer email background color (hex).',
                'required' => true,
                'hex' => true,
            ],
            'body_color' => [
                'type' => 'string',
                'description' => 'Inner content background color (hex).',
                'required' => true,
                'hex' => true,
            ],
            'text_color' => [
                'type' => 'string',
                'description' => 'Primary text color (hex).',
                'required' => true,
                'hex' => true,
            ],
            'muted_color' => [
                'type' => 'string',
                'description' => 'Muted / footer text color (hex).',
                'required' => true,
                'hex' => true,
            ],
            'link_color' => [
                'type' => 'string',
                'description' => 'Default link color (hex).',
                'required' => true,
                'hex' => true,
            ],
            'button_background' => [
                'type' => 'string',
                'description' => 'CTA button background color (hex).',
                'required' => true,
                'hex' => true,
            ],
            'button_text' => [
                'type' => 'string',
                'description' => 'CTA button text color (hex).',
                'required' => true,
                'hex' => true,
            ],
            'font_family' => [
                'type' => 'string',
                'description' => 'Email-safe font stack, e.g. Arial, Helvetica, sans-serif.',
                'required' => true,
            ],
            'font_size' => [
                'type' => 'integer',
                'description' => 'Base body font size in pixels.',
                'required' => true,
                'min' => 1,
                'max' => 32,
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
            ],
            'footer_html' => [
                'type' => 'string',
                'description' => 'Required footer. Every template must contain its text. Empty string turns the requirement off.',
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

            if ($key === 'footer_html' && str_contains(strtolower($normalized[$key]), '<script')) {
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
}
