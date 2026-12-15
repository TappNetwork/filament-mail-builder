<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Support\ThemeSchema;

#[IsReadOnly]
#[Description('Read the brand theme: every field with its current value, which fields were saved (the rest come from config), and the rules save-theme-tool enforces. Templates follow it through theme tags, so these values are what recipients get.')]
class GetThemeTool extends Tool
{
    public function handle(Request $request, ThemeRepository $themes): Response|ResponseFactory
    {
        return Response::structured([
            'theme' => $themes->resolved(),
            'saved_fields' => array_keys($themes->stored()),
            'fields' => ThemeSchema::definition(),
        ]);
    }
}
