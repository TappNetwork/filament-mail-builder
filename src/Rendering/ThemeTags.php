<?php

namespace Tapp\FilamentMailBuilder\Rendering;

use Tapp\FilamentMailBuilder\Support\ThemeSchema;

/**
 * Reserved `{{ theme.name }}` tags. Saved HTML refers to the brand theme instead of copying it, and the renderer
 * fills the tags from the current theme on every render, so a theme change reaches live mail, previews and the next
 * send without a new version.
 *
 * Value tags (`{{ theme.button_background }}`) are escaped and only exist for fields validated as safe inside an
 * attribute or a style value. Block tags (`{{ theme.footer }}`, `{{ theme.logo }}`) expand to markup built from the
 * theme, and are only allowed in the body, never inside a tag.
 */
class ThemeTags
{
    public const PATTERN = '/\{\{\s*theme\.([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/';

    public const FOOTER = 'footer';

    public const LOGO = 'logo';

    /**
     * @return list<string>
     */
    public static function blocks(): array
    {
        return [self::FOOTER, self::LOGO];
    }

    /**
     * @return list<string>
     */
    public static function available(): array
    {
        return [...ThemeSchema::tagKeys(), ...self::blocks()];
    }

    /**
     * @return list<string> tag names used, in order, without duplicates
     */
    public static function names(string $content): array
    {
        preg_match_all(self::PATTERN, $content, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * Every valid theme tag becomes a placeholder, so the variable checks see a document with no theme tags in it.
     */
    public static function neutralize(string $content): string
    {
        return (string) preg_replace_callback(
            self::PATTERN,
            fn (array $matches): string => in_array($matches[1], self::available(), true) ? 'THEME' : $matches[0],
            $content,
        );
    }

    /**
     * @param  array<string, mixed>  $theme  the resolved theme
     */
    public function apply(string $html, array $theme): string
    {
        return (string) preg_replace_callback(
            self::PATTERN,
            fn (array $matches): string => $this->value($matches[1], $theme),
            $html,
        );
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    protected function value(string $name, array $theme): string
    {
        return match (true) {
            $name === self::FOOTER => (string) ($theme['footer_html'] ?? ''),
            $name === self::LOGO => $this->logo($theme),
            in_array($name, ThemeSchema::tagKeys(), true) => e((string) ($theme[$name] ?? '')),
            default => '',
        };
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    protected function logo(array $theme): string
    {
        $url = (string) ($theme['logo_url'] ?? '');

        if ($url === '') {
            return '';
        }

        return sprintf(
            '<img src="%s" alt="%s" width="%d" style="display:block;border:0;outline:none;max-width:100%%;height:auto;">',
            e($url),
            e((string) ($theme['logo_alt'] ?? '')),
            (int) ($theme['logo_width'] ?? 160),
        );
    }
}
