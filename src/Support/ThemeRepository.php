<?php

namespace Tapp\FilamentMailBuilder\Support;

use Tapp\FilamentMailBuilder\Models\MailBuilderTheme;

class ThemeRepository
{
    /**
     * Config defaults merged with stored overrides.
     *
     * @return array<string, mixed>
     */
    public function resolved(): array
    {
        return array_merge($this->defaults(), $this->stored());
    }

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        $config = config('filament-mail-builder.theme', []);
        $defaults = [];

        foreach (ThemeSchema::keys() as $key) {
            $defaults[$key] = $config[$key] ?? match ($key) {
                'content_width' => 600,
                'font_size' => 16,
                'logo_width' => 160,
                'logo_url', 'logo_alt', 'footer_html' => '',
                default => '',
            };
        }

        return $defaults;
    }

    /**
     * @return array<string, mixed>
     */
    public function stored(): array
    {
        $record = MailBuilderTheme::query()->first();

        if (! $record || ! is_array($record->settings)) {
            return [];
        }

        return array_intersect_key($record->settings, array_flip(ThemeSchema::keys()));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function update(array $overrides): array
    {
        $validation = ThemeSchema::validate($overrides);

        if (! $validation['valid']) {
            throw new \InvalidArgumentException(implode(' ', $validation['errors']));
        }

        $record = MailBuilderTheme::query()->first();

        if (! $record) {
            $record = new MailBuilderTheme;
        }

        $settings = array_merge($this->stored(), $validation['theme']);
        $record->settings = $settings;
        $record->save();

        return $this->resolved();
    }

    /**
     * Replace stored theme entirely (missing keys fall back to config on resolve).
     *
     * @param  array<string, mixed>  $theme
     * @return array<string, mixed>
     */
    public function replace(array $theme): array
    {
        $validation = ThemeSchema::validate($theme);

        if (! $validation['valid']) {
            throw new \InvalidArgumentException(implode(' ', $validation['errors']));
        }

        $record = MailBuilderTheme::query()->first() ?? new MailBuilderTheme;
        $record->settings = $validation['theme'];
        $record->save();

        return $this->resolved();
    }
}
