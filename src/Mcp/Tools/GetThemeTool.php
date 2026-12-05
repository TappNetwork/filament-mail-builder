<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;

#[Description('Get the resolved brand theme (database overrides merged over config defaults).')]
class GetThemeTool extends Tool
{
    public function handle(Request $request): Response
    {
        $repo = app(ThemeRepository::class);

        return Response::text(json_encode([
            'theme' => $repo->resolved(),
            'stored_overrides' => $repo->stored(),
            'defaults' => $repo->defaults(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
