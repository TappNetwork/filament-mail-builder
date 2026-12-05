<?php

use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Rendering\TemplateRenderer;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;

it('renders email-safe html and plain text with defaults', function () {
    $template = EmailTemplate::factory()->create([
        'key' => 'onboarding.welcome',
        'subject' => 'Welcome {{ first_name }}',
        'preview_text' => 'Glad you joined {{ company }}',
    ]);

    $rendered = app(TemplateRenderer::class)->render($template, [
        'first_name' => 'Jordan',
    ]);

    expect($rendered['subject'])->toBe('Welcome Jordan')
        ->and($rendered['preview_text'])->toBe('Glad you joined Our team')
        ->and($rendered['html'])->toContain('Hello Jordan')
        ->and($rendered['html'])->toContain('<table')
        ->and($rendered['html'])->toContain('style=')
        ->and($rendered['html'])->not->toContain('{{ first_name }}')
        ->and($rendered['text'])->toContain('Jordan')
        ->and($rendered['text'])->toContain('Get started');
});

it('uses configured company default when sample omits it', function () {
    $template = EmailTemplate::factory()->create([
        'variables' => [
            ['name' => 'first_name', 'default' => 'friend'],
            ['name' => 'company', 'default' => 'Registry'],
            ['name' => 'unsubscribe_url', 'default' => 'https://example.com/unsubscribe'],
        ],
    ]);

    $rendered = app(TemplateRenderer::class)->render($template, []);

    expect($rendered['html'])->toContain('Hello friend')
        ->and($rendered['html'])->toContain('Welcome to Registry');
});

it('resolves a relative logo_url against APP_URL', function () {
    config(['app.url' => 'https://registry.example.test']);

    $template = EmailTemplate::factory()->create([
        'blocks' => [
            [
                'type' => 'heading',
                'data' => ['text' => 'Hello', 'level' => 1, 'align' => 'left'],
            ],
        ],
    ]);

    $rendered = app(TemplateRenderer::class)->render($template, [], [
        'logo_url' => '/images/dhf-logo.png',
        'logo_alt' => 'Delaware Health Force',
        'logo_width' => 160,
        'footer_html' => '',
        'content_width' => 600,
        'background_color' => '#EEF2F8',
        'body_color' => '#ffffff',
        'text_color' => '#1f2937',
        'muted_color' => '#6b7280',
        'link_color' => '#682C68',
        'button_background' => '#0A6588',
        'button_text' => '#ffffff',
        'font_family' => 'Roboto, Arial, Helvetica, sans-serif',
        'font_size' => 16,
    ]);

    expect($rendered['html'])->toContain('src="https://registry.example.test/images/dhf-logo.png"')
        ->and($rendered['text'])->toContain('https://registry.example.test/images/dhf-logo.png');
});

it('renders the brand footer exactly once when the template has no footer block', function () {
    $template = EmailTemplate::factory()->create([
        'blocks' => [
            [
                'type' => 'heading',
                'data' => ['text' => 'Hello', 'level' => 1, 'align' => 'left'],
            ],
            [
                'type' => 'text',
                'data' => ['html' => '<p>Body copy</p>', 'align' => 'left'],
            ],
        ],
    ]);

    app(ThemeRepository::class)->update([
        'footer_html' => '<p>Shared brand footer line</p>',
    ]);

    $rendered = app(TemplateRenderer::class)->render($template);

    expect(substr_count($rendered['html'], 'Shared brand footer line'))->toBe(1)
        ->and(substr_count($rendered['text'], 'Shared brand footer line'))->toBe(1);
});

it('skips theme footer_html when the template already has a footer block', function () {
    $template = EmailTemplate::factory()->create([
        'blocks' => [
            [
                'type' => 'heading',
                'data' => ['text' => 'Hello', 'level' => 1, 'align' => 'left'],
            ],
            [
                'type' => 'footer',
                'data' => ['html' => '<p>Template footer only</p>', 'align' => 'center'],
            ],
        ],
    ]);

    app(ThemeRepository::class)->update([
        'footer_html' => '<p>Theme brand footer should not appear</p>',
    ]);

    $rendered = app(TemplateRenderer::class)->render($template);

    expect(substr_count($rendered['html'], 'Template footer only'))->toBe(1)
        ->and($rendered['html'])->not->toContain('Theme brand footer should not appear')
        ->and(substr_count($rendered['text'], 'Template footer only'))->toBe(1)
        ->and($rendered['text'])->not->toContain('Theme brand footer should not appear');
});
