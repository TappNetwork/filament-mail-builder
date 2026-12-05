<?php

namespace Tapp\FilamentMailBuilder\Mcp;

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Tapp\FilamentMailBuilder\Mcp\Resources\BlockModelResource;
use Tapp\FilamentMailBuilder\Mcp\Tools\CreateTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetThemeTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\ListTemplatesTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PreviewTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PreviewThemeTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\ReadTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\UpdateTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\UpdateThemeTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\ValidateTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\ValidateThemeTool;

#[Name('Mail Builder')]
#[Version('0.1.0')]
#[Instructions('Manage Laravel email templates as structured blocks that render to email-safe HTML. Read the block-model resource before creating templates. Use get/update/validate/preview theme tools for brand kit colors, fonts, logo, and footer. Always validate then preview.')]
class MailBuilderServer extends Server
{
    protected array $tools = [
        ListTemplatesTool::class,
        ReadTemplateTool::class,
        CreateTemplateTool::class,
        UpdateTemplateTool::class,
        ValidateTemplateTool::class,
        PreviewTemplateTool::class,
        GetThemeTool::class,
        UpdateThemeTool::class,
        ValidateThemeTool::class,
        PreviewThemeTool::class,
    ];

    protected array $resources = [
        BlockModelResource::class,
    ];
}
