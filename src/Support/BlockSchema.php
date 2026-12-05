<?php

namespace Tapp\FilamentMailBuilder\Support;

class BlockSchema
{
    /**
     * Allowed block types and their expected data keys.
     *
     * @return array<string, array{description: string, fields: array<string, string>}>
     */
    public static function definition(): array
    {
        return [
            'heading' => [
                'description' => 'Section heading rendered as h1–h3 inside a table cell.',
                'fields' => [
                    'text' => 'Heading text. Supports {{ variables }}.',
                    'level' => '1, 2, or 3. Defaults to 1.',
                    'align' => 'left, center, or right.',
                ],
            ],
            'text' => [
                'description' => 'Paragraph / rich text. Prefer simple tags: p, strong, em, a, br, ul, ol, li.',
                'fields' => [
                    'html' => 'HTML fragment. Supports {{ variables }}.',
                    'align' => 'left, center, or right.',
                ],
            ],
            'button' => [
                'description' => 'Call-to-action button as a bulletproof table link.',
                'fields' => [
                    'label' => 'Button label. Supports {{ variables }}.',
                    'url' => 'Destination URL. Supports {{ variables }}.',
                    'align' => 'left, center, or right.',
                ],
            ],
            'image' => [
                'description' => 'Linked or unlinked image. Use absolute https URLs.',
                'fields' => [
                    'src' => 'Image URL.',
                    'alt' => 'Alt text.',
                    'url' => 'Optional click-through URL.',
                    'width' => 'Optional width in pixels (max content width).',
                    'align' => 'left, center, or right.',
                ],
            ],
            'divider' => [
                'description' => 'Horizontal rule for visual separation.',
                'fields' => [
                    'color' => 'Hex color. Defaults to theme muted color.',
                ],
            ],
            'spacer' => [
                'description' => 'Vertical empty space.',
                'fields' => [
                    'height' => 'Height in pixels. Defaults to 24.',
                ],
            ],
            'columns' => [
                'description' => 'Two equal columns of nested blocks. Keep content simple for email clients.',
                'fields' => [
                    'left' => 'Array of blocks for the left column.',
                    'right' => 'Array of blocks for the right column.',
                ],
            ],
            'footer' => [
                'description' => 'Muted footer with company / unsubscribe copy.',
                'fields' => [
                    'html' => 'Footer HTML. Supports {{ variables }} such as unsubscribe_url.',
                    'align' => 'left, center, or right.',
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return array_keys(self::definition());
    }

    public static function agentGuideMarkdown(): string
    {
        $lines = [
            '# Filament Mail Builder — block model for agents',
            '',
            'Design templates as an ordered JSON array of blocks. The package renders them to email-safe HTML (nested tables, inline CSS) and a plain-text alternative. Do not invent free-form full-document HTML.',
            '',
            '## Template fields',
            '',
            '- `key` — unique machine id, e.g. `auth.welcome`',
            '- `name` — human label',
            '- `subject` — subject line; may include `{{ variables }}`',
            '- `preview_text` — inbox snippet / preheader',
            '- `variables` — list of `{ "name": "...", "default": "..." }`',
            '- `blocks` — ordered block array',
            '',
            '## Variables',
            '',
            'Use double curly braces with optional spaces: `{{ first_name }}`.',
            'Declare every variable you use. At send time, missing values fall back to the declared default. Values are HTML-escaped in HTML output.',
            '',
            '## Email-safe rules',
            '',
            '- Prefer the built-in block types below over raw layout HTML.',
            '- Use absolute `https://` image and link URLs.',
            '- Keep rich text tags simple: `p`, `strong`, `em`, `a`, `br`, `ul`, `ol`, `li`.',
            '- Avoid scripts, forms, video, position/float CSS, web fonts, and CSS grid/flex as the primary layout.',
            '- Put unsubscribe / company info in a `footer` block **or** theme `footer_html` (theme footer is skipped when a footer block exists). Pass `unsubscribe_url` when sending marketing mail.',
            '- After drafting, call `validate-template` then `preview-template` before relying on the template.',
            '- Set brand colors / logo / footer with `get-theme`, `validate-theme`, `update-theme`, then `preview-theme`. Prefer absolute https for `logo_url`.',
            '',
            '## Block types',
            '',
        ];

        foreach (self::definition() as $type => $meta) {
            $lines[] = "### `{$type}`";
            $lines[] = $meta['description'];
            $lines[] = '';
            foreach ($meta['fields'] as $field => $description) {
                $lines[] = "- `data.{$field}` — {$description}";
            }
            $lines[] = '';
        }

        $lines[] = '## Example block';
        $lines[] = '';
        $lines[] = '```json';
        $lines[] = json_encode([
            'type' => 'heading',
            'data' => [
                'text' => 'Hello {{ first_name }}',
                'level' => 1,
                'align' => 'left',
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $lines[] = '```';
        $lines[] = '';
        $lines[] = ThemeSchema::agentGuideMarkdown();

        return implode("\n", $lines);
    }
}
