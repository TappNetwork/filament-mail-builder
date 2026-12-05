<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Support\ThemeSchema;
use Throwable;

#[Description('Update brand theme settings. Pass theme_json with any subset of theme keys; values merge into stored overrides. Prefer validate-theme first.')]
class UpdateThemeTool extends Tool
{
    public function handle(Request $request): Response
    {
        $raw = (string) ($request->get('theme_json') ?? '');

        if (trim($raw) === '') {
            return Response::error('theme_json is required.');
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return Response::error('theme_json must be a JSON object.');
        }

        $validation = ThemeSchema::validate($decoded);

        if (! $validation['valid']) {
            return Response::error('Validation failed: '.implode(' ', $validation['errors']));
        }

        try {
            $replace = filter_var($request->get('replace'), FILTER_VALIDATE_BOOLEAN);
            $theme = $replace
                ? app(ThemeRepository::class)->replace($validation['theme'])
                : app(ThemeRepository::class)->update($validation['theme']);
        } catch (Throwable $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::text(json_encode([
            'theme' => $theme,
            'warnings' => $validation['warnings'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'theme_json' => $schema->string()
                ->description('JSON object of theme keys to update (see block-model brand theme section).')
                ->required(),
            'replace' => $schema->boolean()
                ->description('When true, replace stored overrides entirely instead of merging.')
                ->default(false),
        ];
    }
}
