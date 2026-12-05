<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Tapp\FilamentMailBuilder\Support\ThemeSchema;

#[Description('Validate a brand theme payload without saving it.')]
class ValidateThemeTool extends Tool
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

        $result = ThemeSchema::validate($decoded);

        return Response::text(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'theme_json' => $schema->string()
                ->description('JSON object of theme keys to validate.')
                ->required(),
        ];
    }
}
