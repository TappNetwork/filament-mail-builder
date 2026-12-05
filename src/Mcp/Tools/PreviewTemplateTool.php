<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Rendering\TemplateRenderer;

#[Description('Render an existing template with sample data and return subject, HTML, and plain text.')]
class PreviewTemplateTool extends Tool
{
    public function handle(Request $request): Response
    {
        $key = (string) $request->get('key');
        $template = EmailTemplate::query()->where('key', $key)->first();

        if (! $template) {
            return Response::error("Email template [{$key}] was not found.");
        }

        $sample = config('filament-mail-builder.preview_sample_data', []);

        if (filled($request->get('sample_data_json'))) {
            $decoded = json_decode((string) $request->get('sample_data_json'), true);
            if (! is_array($decoded)) {
                return Response::error('sample_data_json must be a JSON object.');
            }
            $sample = $decoded;
        }

        $rendered = app(TemplateRenderer::class)->render($template, $sample);

        return Response::text(json_encode($rendered, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Template key.')->required(),
            'sample_data_json' => $schema->string()->description('JSON object of variable values for this preview.'),
        ];
    }
}
