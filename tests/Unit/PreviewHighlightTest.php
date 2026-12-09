<?php

use Tapp\FilamentMailBuilder\Preview\PreviewVariables;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;
use Tapp\FilamentMailBuilder\Rendering\VariableInterpolator;

/**
 * @return list<string> the text of every element marked as the highlight for $name
 */
function highlightedValues(string $html, string $name): array
{
    $document = new DOMDocument;
    $previous = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $values = [];

    foreach ((new DOMXPath($document))->query(sprintf('//*[@%s="%s"]', VariableInterpolator::HIGHLIGHT_ATTRIBUTE, $name)) as $element) {
        $values[] = $element->textContent;
    }

    return $values;
}

function previewOf(string $html, array $data, PreviewVariables $mode = PreviewVariables::Highlighted, string $subject = 's')
{
    return app(HtmlRenderer::class)->preview($subject, $html, $data, $mode);
}

function bodyOf(string $markup): string
{
    return '<html><head><title>t</title></head><body>'.$markup.'</body></html>';
}

$data = ['first_name' => 'Alex', 'company' => 'Acme & Co', 'action_url' => 'https://example.com/app'];

it('marks each sample value in body text', function () use ($data) {
    $preview = previewOf(welcomeHtml(), $data);

    expect($preview->subject)->toBe('s')
        ->and(highlightedValues($preview->html, 'first_name'))->toBe(['Alex'])
        ->and(highlightedValues($preview->html, 'company'))->toBe(['Acme & Co', 'Acme & Co']);
});

it('keeps attributes, the title and comments plain so the email still works', function () use ($data) {
    $html = '<html><head><title>{{ company }}</title><style>/* {{ company }} */</style></head><body><!-- {{ company }} --><a href="{{ action_url }}" title="{{ first_name }}">Go</a><img alt="{{ first_name }}" src="https://example.com/a.png"></body></html>';

    $preview = previewOf($html, $data)->html;

    expect($preview)->toContain('<title>Acme &amp; Co</title>')
        ->and($preview)->toContain('<!-- Acme &amp; Co -->')
        ->and($preview)->toContain('href="https://example.com/app" title="Alex"')
        ->and($preview)->toContain('alt="Alex"')
        ->and($preview)->not->toContain(VariableInterpolator::HIGHLIGHT_ATTRIBUTE);
});

it('does not end a tag at a > inside a quoted attribute', function () use ($data) {
    $html = bodyOf('<p title="a > {{ first_name }}" data-x=\'b > {{ company }}\'>{{ first_name }}</p>');

    $preview = previewOf($html, $data)->html;

    expect(highlightedValues($preview, 'first_name'))->toBe(['Alex'])
        ->and(highlightedValues($preview, 'company'))->toBe([])
        ->and($preview)->toContain('title="a > Alex"')
        ->and($preview)->toContain("data-x='b > Acme &amp; Co'");
});

it('escapes a hostile sample value inside the highlight', function () {
    $preview = previewOf(bodyOf('<p>{{ first_name }}</p>'), ['first_name' => '<script>x</script>'])->html;

    expect(highlightedValues($preview, 'first_name'))->toBe(['<script>x</script>'])
        ->and($preview)->not->toContain('<script>');
});

it('shows the raw tags highlighted in text and untouched in attributes and the subject', function () use ($data) {
    $preview = previewOf(welcomeHtml(), $data, PreviewVariables::Raw, 'Hi {{ first_name }}');

    expect($preview->subject)->toBe('Hi {{ first_name }}')
        ->and(highlightedValues($preview->html, 'first_name'))->toBe(['{{ first_name }}'])
        ->and($preview->html)->toContain('href="{{ action_url }}"')
        ->and($preview->html)->toContain('<title>Welcome to {{ company }}</title>')
        ->and($preview->html)->not->toContain('Alex');
});

it('shows a variable with no sample as its tag, never an empty highlight', function () {
    $preview = previewOf(bodyOf('<p>Hi {{ first_name }}</p>'), [])->html;

    expect(highlightedValues($preview, 'first_name'))->toBe(['{{ first_name }}']);
});

it('renders for sending without any highlight', function () use ($data) {
    $sent = app(HtmlRenderer::class)->render('Hi {{ first_name }}', welcomeHtml(), $data)->html;

    expect($sent)->toContain('Hello Alex</h1>')
        ->and($sent)->not->toContain(VariableInterpolator::HIGHLIGHT_ATTRIBUTE);
});

it('falls back to plain values when there is no body', function () use ($data) {
    expect(previewOf('<p>{{ first_name }}</p>', $data)->html)->toBe('<p>Alex</p>');
});

it('builds the preview text from the unhighlighted render, so a hidden preheader stays out of it', function (PreviewVariables $mode) use ($data) {
    $html = bodyOf('<div style="display:none;max-height:0;overflow:hidden;">Preheader for {{ first_name }}</div><p>Hello {{ first_name }}</p>');

    $sent = app(HtmlRenderer::class)->render('s', $html, $data);
    $preview = previewOf($html, $data, $mode);

    expect($sent->text)->toBe('Hello Alex')
        ->and($preview->text)->toBe($mode === PreviewVariables::Raw ? 'Hello {{ first_name }}' : $sent->text)
        ->and($preview->text)->not->toContain('Preheader');
})->with([PreviewVariables::Highlighted, PreviewVariables::Raw]);
