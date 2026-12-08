<?php

use Tapp\FilamentMailBuilder\Rendering\ContentHash;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;

it('escapes variables in the html but not in the subject', function () {
    $rendered = app(HtmlRenderer::class)->render(
        'Welcome, {{ first_name }}',
        welcomeHtml(),
        ['first_name' => 'Sam & <b>Co</b>', 'company' => 'Acme Health', 'action_url' => 'https://example.com/app'],
    );

    expect($rendered->subject)->toBe('Welcome, Sam & <b>Co</b>')
        ->and($rendered->html)->toContain('Hello Sam &amp; &lt;b&gt;Co&lt;/b&gt;')
        ->and($rendered->html)->not->toContain('<b>Co</b>');
});

it('builds plain text with link urls and without the hidden preheader', function () {
    $rendered = app(HtmlRenderer::class)->render('Hi', welcomeHtml(), [
        'first_name' => 'Sam',
        'company' => 'Acme Health',
        'action_url' => 'https://example.com/app',
    ]);

    expect($rendered->text)->toContain('Hello Sam')
        ->and($rendered->text)->toContain('Open your account (https://example.com/app)')
        ->and($rendered->text)->toContain('Sent by Acme Health.')
        ->and($rendered->text)->not->toContain('Your account at Acme Health is ready.')
        ->and($rendered->text)->not->toContain('<');
});

it('hashes the same content the same way regardless of line endings', function () {
    expect(ContentHash::of('Hi', "<p>a</p>\r\n"))->toBe(ContentHash::of('Hi', '<p>a</p>'))
        ->and(ContentHash::of('Hi', '<p>a</p>'))->not->toBe(ContentHash::of('Hi', '<p>b</p>'))
        ->and(ContentHash::of('Hi', '<p>a</p>'))->not->toBe(ContentHash::of('Hey', '<p>a</p>'));
});
