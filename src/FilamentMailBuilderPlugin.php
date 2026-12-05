<?php

namespace Tapp\FilamentMailBuilder;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Tapp\FilamentMailBuilder\Filament\Pages\ManageMailBuilderTheme;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\EmailTemplateResource;

class FilamentMailBuilderPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'filament-mail-builder';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                EmailTemplateResource::class,
            ])
            ->pages([
                ManageMailBuilderTheme::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
