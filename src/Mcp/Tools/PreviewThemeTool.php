<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Rendering\TemplateRenderer;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Support\ThemeSchema;

#[Description('Preview a template rendered with the current brand theme, or with an optional draft theme_json that is not saved.')]
class PreviewThemeTool extends Tool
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

        $themeOverride = null;

        if (filled($request->get('theme_json'))) {
            $decodedTheme = json_decode((string) $request->get('theme_json'), true);
            if (! is_array($decodedTheme)) {
                return Response::error('theme_json must be a JSON object.');
            }

            $validation = ThemeSchema::validate($decodedTheme);
            if (! $validation['valid']) {
                return Response::error('Validation failed: '.implode(' ', $validation['errors']));
            }

            $themeOverride = array_merge(app(ThemeRepository::class)->resolved(), $validation['theme']);
        }

        $rendered = app(TemplateRenderer::class)->render($template, $sample, $themeOverride);

        return Response::text(json_encode([
            'theme' => $themeOverride ?? app(ThemeRepository::class)->resolved(),
            'rendered' => $rendered,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Template key to render.')->required(),
            'sample_data_json' => $schema->string()->description('JSON object of variable values.'),
            'theme_json' => $schema->string()->description('Optional draft theme overrides (not saved).'),
        ];
    }
}
