<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Tapp\FilamentMailBuilder\Preview\TemplatePreviewer;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

#[IsReadOnly]
#[Description('Render a saved version, or unsaved subject and HTML, with sample data. Returns a PNG of the email, the rendered HTML and plain text, the content_hash to publish, lint results, and a signed preview_url (omitted when sample_data_json is set, so real data is never stored). Show the PNG to the user before publishing.')]
class PreviewTemplateTool extends Tool
{
    public function handle(Request $request, TemplateRegistry $registry, TemplateVersions $versions, TemplatePreviewer $previewer): Response|ResponseFactory
    {
        $key = (string) $request->get('key');

        if (! $registry->has($key)) {
            return Response::error("Email template [{$key}] is not registered. Call get-guide-tool to list keys.");
        }

        $sampleData = [];

        if (filled($request->get('sample_data_json'))) {
            $decoded = json_decode((string) $request->get('sample_data_json'), true);

            if (! is_array($decoded)) {
                return Response::error('sample_data_json must be a JSON object.');
            }

            $sampleData = $decoded;
        }

        $html = $request->get('html');
        $number = $request->get('version');
        $version = null;

        if (is_string($html) && $html !== '') {
            $subject = (string) $request->get('subject');
        } else {
            $version = $versions->find($key, is_numeric($number) ? (int) $number : null);

            if (! $version) {
                return Response::error("Nothing to preview for [{$key}]. Pass html, or save a version first.");
            }

            $subject = $version->subject;
            $html = $version->html;
        }

        $width = $request->get('width');

        try {
            $preview = $previewer->preview(
                $registry->get($key),
                $subject,
                $html,
                $sampleData,
                is_numeric($width) ? max(320, min(1200, (int) $width)) : null,
            );
        } catch (InvalidArgumentException $exception) {
            return Response::error($exception->getMessage());
        }

        $payload = [
            'key' => $key,
            'version' => $version?->number,
            'saved' => $version !== null,
            'content_hash' => $preview->contentHash,
            'subject' => $preview->rendered->subject,
            'preview_url' => $preview->url,
            'image' => $preview->png !== null ? 'attached' : 'unavailable: '.$preview->imageUnavailableReason,
            'lint' => [
                'errors' => $preview->lint->errors,
                'warnings' => $preview->lint->warnings,
            ],
            'text' => $preview->rendered->text,
            'html' => $preview->rendered->html,
        ];

        $responses = [Response::text((string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))];

        if ($preview->png !== null) {
            $responses[] = Response::image($preview->png, 'image/png');
        }

        return Response::make($responses)->withStructuredContent($payload);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Template key.')->required(),
            'version' => $schema->integer()->description('Saved version to render. Defaults to the newest. Ignored when html is given.'),
            'subject' => $schema->string()->description('Unsaved subject to render with html.'),
            'html' => $schema->string()->description('Unsaved full HTML document to render instead of a saved version.'),
            'sample_data_json' => $schema->string()->description('JSON object that overrides the key\'s sample variable values.'),
            'width' => $schema->integer()->description('Viewport width in pixels, 320 to 1200. Use 375 for a phone preview. Defaults to 600.'),
        ];
    }
}
