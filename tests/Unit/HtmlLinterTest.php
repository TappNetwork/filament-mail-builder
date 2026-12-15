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
    $result = lintWelcome(themedWelcomeHtml());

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
    'entity-split javascript url' => ['<a href="java&#x09;script:alert(1)">x</a>', 'javascript: URL'],
    'newline-split javascript url' => ['<a href="java&#10;script:alert(1)">x</a>', 'javascript: URL'],
    'control character before scheme' => ['<a href="&#x01;javascript:alert(1)">x</a>', 'javascript: URL'],
    'named entity tab' => ['<a href="java&Tab;script:alert(1)">x</a>', 'javascript: URL'],
    'named entity newline' => ['<a href="java&NewLine;script:alert(1)">x</a>', 'javascript: URL'],
    'named entity colon' => ['<a href="javascript&colon;alert(1)">x</a>', 'javascript: URL'],
    'numeric entity letter' => ['<a href="&#106;avascript:alert(1)">x</a>', 'javascript: URL'],
    'numeric entity without semicolon' => ['<a href="java&#x09script:alert(1)">x</a>', 'javascript: URL'],
    'unquoted url' => ['<a href=javascript:alert(1)>x</a>', 'javascript: URL'],
    'single quoted url' => ["<a href='javascript:alert(1)'>x</a>", 'javascript: URL'],
    'no space between attributes' => ['<a class="b"href="javascript:alert(1)">x</a>', 'javascript: URL'],
    'slash instead of space' => ['<a/href="javascript:alert(1)">x</a>', 'javascript: URL'],
    'slash before event handler' => ['<img src="https://example.com/a.png" alt="x" width="1"/onerror=alert(1)>', 'Event handler attribute onerror'],
    'mixed case vbscript' => ['<a href="VbScRiPt:msgbox(1)">x</a>', 'vbscript: URL'],
    'file url' => ['<a href="file:///etc/passwd">x</a>', 'file: URL'],
    'ftp url' => ['<a href="ftp://example.com/a">x</a>', 'ftp: URL'],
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

it('needs the footer tag, or the typed footer text, when the theme has a footer', function () {
    app(ThemeRepository::class)->replace(['footer_html' => '<p>Sent by <strong>Acme Health</strong>.</p>']);

    $themed = lintWelcome(themedWelcomeHtml());
    expect($themed->passes())->toBeTrue()
        ->and($themed->warnings)->toBe([]);

    $legacy = lintWelcome(welcomeHtml());
    expect($legacy->passes())->toBeTrue()
        ->and(implode("\n", $legacy->warnings))->toContain('The footer text is typed into this email, so a footer change will not reach it');

    $neither = str_replace('Sent by Acme Health.', 'Bye.', welcomeHtml());
    expect(lintWelcome($neither)->errors)->toContain('The brand footer is missing. Put {{ theme.footer }} where the footer goes. The app fills it from the brand theme, so footer changes reach live mail.');
});

it('warns when the footer is both typed and tagged', function () {
    app(ThemeRepository::class)->replace(['footer_html' => '<p>Sent by Acme Health.</p>']);

    $both = str_replace('Open your account</a>', 'Open your account</a> Sent by Acme Health.', themedWelcomeHtml());

    expect(lintWelcome($both)->warnings)->toContain('The footer text appears here as well as in {{ theme.footer }}, so recipients would see it twice. Remove the typed copy.');
});

it('warns about a theme color typed into the HTML', function () {
    app(ThemeRepository::class)->replace(['button_background' => '#0f766e']);

    $result = lintWelcome(str_replace('{{ theme.button_background }}', '#0f766e', themedWelcomeHtml()));

    expect($result->passes())->toBeTrue()
        ->and(implode("\n", $result->warnings))->toContain('The color #0f766e is written into the HTML and matches theme.button_background');
});

it('accepts theme tags and rejects misuse of them', function (string $html, string $error) {
    $result = lintWelcome($html);

    expect($result->passes())->toBeFalse()
        ->and(implode("\n", $result->errors))->toContain($error);
})->with([
    'unknown tag' => [fn () => str_replace('{{ theme.text_color }}', '{{ theme.nope }}', themedWelcomeHtml()), '{{ theme.nope }} is not a theme tag'],
    'footer_html is not a tag' => [fn () => str_replace('{{ theme.footer }}', '{{ theme.footer_html }}', themedWelcomeHtml()), '{{ theme.footer_html }} is not a theme tag'],
    'logo url is not a tag' => [fn () => str_replace('{{ theme.logo }}', '<img src="{{ theme.logo_url }}" alt="" width="10">', themedWelcomeHtml()), '{{ theme.logo_url }} is not a theme tag'],
    'block tag in an attribute' => [fn () => str_replace('alt=""', '', str_replace('<a href', '<a title="{{ theme.footer }}" href', themedWelcomeHtml())), 'expand to markup, so they go in the body, not inside a tag'],
    'block tag in title' => [fn () => str_replace('<title>Welcome', '<title>{{ theme.logo }} Welcome', themedWelcomeHtml()), 'cannot go in <style> or <title>'],
    'tag in an unquoted attribute' => [fn () => str_replace('<a href', '<a data-x={{ theme.text_color }} href', themedWelcomeHtml()), 'unquoted attribute'],
    'malformed tag' => [fn () => str_replace('{{ theme.text_color }}', '{{ theme.text_color }', themedWelcomeHtml()), 'is not part of a valid variable tag'],
]);

it('rejects a theme tag in the subject', function () {
    $result = lintWelcome(themedWelcomeHtml(), 'Welcome {{ theme.text_color }}');

    expect($result->errors)->toContain('Theme tags only work in the HTML, not the subject.');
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

it('allows https, http, mailto, tel, anchor and relative links', function (string $href) {
    $result = lintWelcome(withBody('<a href="'.$href.'">x</a>'));

    expect($result->errors)->toBe([]);
})->with(['https://example.com/a', 'http://example.com/a', 'mailto:help@example.com', 'tel:+13025550100', '#top', '/account', 'account/settings', '{{ action_url }}']);

it('rejects variables where escaping does not protect the attribute', function (string $markup, string $error) {
    $result = lintWelcome(withBody($markup));

    expect($result->passes())->toBeFalse()
        ->and(implode("\n", $result->errors))->toContain($error);
})->with([
    'unquoted attribute' => ['<a href={{ action_url }}>x</a>', 'unquoted attribute'],
    'unquoted attribute with other attributes' => ['<a class=btn href=https://x.com/?q={{ company }}>x</a>', 'unquoted attribute'],
    'attribute name position' => ['<p {{ company }}>x</p>', 'unquoted attribute'],
    'style attribute' => ['<p style="color:{{ company }}">x</p>', 'style attribute'],
    'style element' => ['<style>p{color:{{ company }}}</style>', '<style>'],
]);

it('allows variables in quoted url attributes, alt text and text', function () {
    $result = lintWelcome(withBody('<img src="https://example.com/a.png" alt="{{ company }}" width="10"><a href=\'{{ action_url }}\'>{{ first_name }}</a>'));

    expect($result->errors)->toBe([]);
});

it('rejects preview highlight markup so a rendered preview cannot be saved', function () {
    $html = withBody('<p><span data-mail-builder-variable="first_name">Alex</span></p>');

    expect(implode("\n", lintWelcome($html)->errors))->toContain('preview highlight markup');
});

it('rejects braces that are not a valid variable tag', function (string $markup) {
    $result = lintWelcome(withBody('<p>'.$markup.'</p>'));

    expect($result->passes())->toBeFalse()
        ->and(implode("\n", $result->errors))->toContain('not part of a valid variable tag');
})->with(['{{ first-name }}', '{{name.first}}', '{{{ company }}}', '{{ company }', '{{ }}', '{{ 1st }}']);

it('rejects a malformed tag in the subject', function () {
    expect(implode("\n", lintWelcome(welcomeHtml(), 'Hi {{ first-name }}')->errors))->toContain('not part of a valid variable tag');
});

it('allows nested braces in css', function () {
    $html = str_replace('</head>', '<style>@media screen{.a{color:red}}</style></head>', welcomeHtml());

    expect(lintWelcome($html)->errors)->toBe([]);
});
