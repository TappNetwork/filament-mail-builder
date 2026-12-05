<?php

use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Rendering\TemplateRenderer;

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
