<?php

use Tapp\FilamentMailBuilder\Preview\PreviewVariables;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;
use Tapp\FilamentMailBuilder\Rendering\VariableInterpolator;

function highlighted(string $name, string $shown): string
{
    return sprintf('<span %s="%s" style="%s">%s</span>', VariableInterpolator::HIGHLIGHT_ATTRIBUTE, $name, VariableInterpolator::HIGHLIGHT_STYLE, $shown);
}

$data = ['first_name' => 'Alex', 'company' => 'Acme & Co', 'action_url' => 'https://example.com/app'];

it('highlights escaped sample values in body text', function () use ($data) {
    $preview = app(HtmlRenderer::class)->preview('Hi {{ first_name }}', welcomeHtml(), $data, PreviewVariables::Highlighted);

    expect($preview->subject)->toBe('Hi Alex')
        ->and($preview->html)->toContain('Hello '.highlighted('first_name', 'Alex').'</h1>')
        ->and($preview->html)->toContain('Welcome to '.highlighted('company', 'Acme &amp; Co').'.')
        ->and($preview->text)->toContain('Hello Alex');
});

it('keeps attributes, the title and comments plain so the email still works', function () use ($data) {
    $html = '<html><head><title>{{ company }}</title><style>/* {{ company }} */</style></head><body><!-- {{ company }} --><a href="{{ action_url }}" title="{{ first_name }}">Go</a><img alt="{{ first_name }}" src="https://example.com/a.png"></body></html>';

    $preview = app(HtmlRenderer::class)->preview('s', $html, $data, PreviewVariables::Highlighted)->html;

    expect($preview)->toContain('<title>Acme &amp; Co</title>')
        ->and($preview)->toContain('<!-- Acme &amp; Co -->')
        ->and($preview)->toContain('href="https://example.com/app" title="Alex"')
        ->and($preview)->toContain('alt="Alex"')
        ->and($preview)->not->toContain(VariableInterpolator::HIGHLIGHT_ATTRIBUTE);
});

it('escapes a hostile sample value inside the highlight', function () {
    $preview = app(HtmlRenderer::class)->preview('s', '<html><body><p>{{ first_name }}</p></body></html>', ['first_name' => '<script>x</script>'], PreviewVariables::Highlighted)->html;

    expect($preview)->toContain(highlighted('first_name', '&lt;script&gt;x&lt;/script&gt;'))
        ->and($preview)->not->toContain('<script>');
});

it('shows the raw tags, highlighted in text and untouched in attributes and the subject', function () use ($data) {
    $preview = app(HtmlRenderer::class)->preview('Hi {{ first_name }}', welcomeHtml(), $data, PreviewVariables::Raw);

    expect($preview->subject)->toBe('Hi {{ first_name }}')
        ->and($preview->html)->toContain('Hello '.highlighted('first_name', '{{ first_name }}'))
        ->and($preview->html)->toContain('href="{{ action_url }}"')
        ->and($preview->html)->toContain('<title>Welcome to {{ company }}</title>')
        ->and($preview->html)->not->toContain('Alex');
});

it('renders for sending without any highlight', function () use ($data) {
    $sent = app(HtmlRenderer::class)->render('Hi {{ first_name }}', welcomeHtml(), $data)->html;

    expect($sent)->toContain('Hello Alex</h1>')
        ->and($sent)->not->toContain(VariableInterpolator::HIGHLIGHT_ATTRIBUTE);
});

it('falls back to plain values when there is no body', function () use ($data) {
    expect(app(HtmlRenderer::class)->preview('s', '<p>{{ first_name }}</p>', $data, PreviewVariables::Highlighted)->html)->toBe('<p>Alex</p>');
});
