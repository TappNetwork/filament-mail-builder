<?php

use Tapp\FilamentMailBuilder\Support\ThemeRepository;

it('falls back to config theme values when nothing is stored', function () {
    config()->set('filament-mail-builder.theme.button_background', '#112233');

    $theme = app(ThemeRepository::class)->resolved();

    expect($theme['button_background'])->toBe('#112233')
        ->and($theme)->toHaveKey('logo_url')
        ->and($theme)->toHaveKey('footer_html');
});

it('merges stored theme overrides over config defaults', function () {
    app(ThemeRepository::class)->replace([
        'button_background' => '#be123c',
        'logo_url' => 'https://cdn.example.com/logo.png',
    ]);

    $theme = app(ThemeRepository::class)->resolved();

    expect($theme['button_background'])->toBe('#be123c')
        ->and($theme['logo_url'])->toBe('https://cdn.example.com/logo.png')
        ->and($theme['content_width'])->toBe(config('filament-mail-builder.theme.content_width'));
});
