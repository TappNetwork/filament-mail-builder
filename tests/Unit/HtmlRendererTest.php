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

it('neutralizes a variable that would turn a link into a script url', function (string $value) {
    $rendered = app(HtmlRenderer::class)->render('Hi', welcomeHtml(), [
        'first_name' => 'Sam',
        'company' => 'Acme Health',
        'action_url' => $value,
    ]);

    expect($rendered->html)->toContain('href="#"')
        ->and(strtolower($rendered->html))->not->toContain('script:')
        ->and(strtolower($rendered->text))->not->toContain('script:');
})->with([
    'plain' => 'javascript:alert(1)',
    'tab inside the scheme' => "java\tscript:alert(1)",
    'newline inside the scheme' => "java\nscript:alert(1)",
    'leading control character' => "\x01javascript:alert(1)",
    'data url' => 'data:text/html,<script>alert(1)</script>',
    'uppercase' => 'JAVASCRIPT:alert(1)',
]);

it('keeps allowed links from variables', function (string $value) {
    $rendered = app(HtmlRenderer::class)->render('Hi', welcomeHtml(), [
        'first_name' => 'Sam',
        'company' => 'Acme Health',
        'action_url' => $value,
    ]);

    expect($rendered->html)->toContain('href="'.e($value).'"');
})->with(['https://example.com/a?b=1&c=2', 'mailto:a@example.com', '/account']);
