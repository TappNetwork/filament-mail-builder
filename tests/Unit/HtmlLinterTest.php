<?php

use Tapp\FilamentMailBuilder\Linting\HtmlLinter;
use Tapp\FilamentMailBuilder\Linting\LintResult;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;

function lintWelcome(string $html, string $subject = 'Welcome'): LintResult
{
    return app(HtmlLinter::class)->lint(app(TemplateRegistry::class)->get('auth.welcome'), $subject, $html);
}

function withBody(string $markup): string
{
    return str_replace('<p style="margin:0 0 24px;">', $markup.'<p style="margin:0 0 24px;">', welcomeHtml());
}

it('passes a well-formed email', function () {
    $result = lintWelcome(welcomeHtml());

    expect($result->errors)->toBe([])
        ->and($result->warnings)->toBe([]);
});

it('rejects email-unsafe markup', function (string $markup, string $error) {
    $result = lintWelcome(withBody($markup));

    expect($result->passes())->toBeFalse()
        ->and(implode("\n", $result->errors))->toContain($error);
})->with([
    'script' => ['<script>alert(1)</script>', '<script> is not allowed'],
    'iframe' => ['<iframe src="https://example.com"></iframe>', '<iframe> is not allowed'],
    'form' => ['<form action="https://example.com"><input name="q"></form>', '<form> is not allowed'],
    'stylesheet link' => ['<link rel="stylesheet" href="https://fonts.example.com/a.css">', '<link> is not allowed'],
    'event handler' => ['<a href="https://example.com" onclick="steal()">x</a>', 'Event handler attribute onclick'],
    'javascript url' => ['<a href="javascript:alert(1)">x</a>', 'javascript: URL'],
    'data url image' => ['<img src="data:image/png;base64,AAAA" alt="x" width="1">', 'data: URL'],
    'insecure image' => ['<img src="http://example.com/a.png" alt="x" width="1">', 'Insecure src'],
    'css import' => ['<style>@import url(https://example.com/a.css);</style>', '@import'],
    'undeclared variable' => ['<p>{{ coupon_code }}</p>', 'Variable {{ coupon_code }} is not sent by the app'],
]);

it('rejects a fragment that is not a full document', function () {
    expect(lintWelcome('<p>Hello</p>')->errors)->toContain('HTML must be a full document with <html> and <body> elements.');
});

it('rejects an undeclared variable in the subject and an empty subject', function () {
    expect(implode("\n", lintWelcome(welcomeHtml(), 'Hi {{ nickname }}')->errors))->toContain('{{ nickname }}')
        ->and(lintWelcome(welcomeHtml(), ' ')->errors)->toContain('Subject is empty.');
});

it('rejects html over the size limit', function () {
    config()->set('filament-mail-builder.lint.max_bytes', 500);

    expect(implode("\n", lintWelcome(welcomeHtml())->errors))->toContain('Gmail clips');
});

it('requires the theme footer text when one is set', function () {
    app(ThemeRepository::class)->replace(['footer_html' => '<p>Sent by <strong>Acme Health</strong>.</p>']);

    expect(lintWelcome(welcomeHtml())->passes())->toBeTrue();

    $withoutFooter = str_replace('Sent by Acme Health.', 'Bye.', welcomeHtml());

    expect(lintWelcome($withoutFooter)->errors)->toContain('The required brand footer is missing. Copy required_footer_html from get-guide into the email.');
});

it('warns about markup that renders badly but still passes', function () {
    $html = str_replace(
        ['<title>Welcome to {{ company }}</title>', '<h1 style="'],
        ['', '<img src="https://example.com/logo.png"><h1 style="float:left;'],
        welcomeHtml(),
    );

    $result = lintWelcome($html);

    expect($result->passes())->toBeTrue()
        ->and(implode("\n", $result->warnings))
        ->toContain('alt text')
        ->toContain('width attribute')
        ->toContain('<title>')
        ->toContain('float');
});
