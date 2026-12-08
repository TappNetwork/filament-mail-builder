<?php

namespace Tapp\FilamentMailBuilder\Mcp;

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetGuideTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PreviewTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PublishTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\SaveTemplateTool;

#[Name('Mail Builder')]
#[Version('0.2.0')]
#[Instructions('Design transactional emails as full HTML with the user. Call get-guide-tool first. Iterate with preview-template-tool and show the user the PNG. Save with save-template-tool; saves are drafts and never reach recipients. Only after the user approves a preview, call publish-template-tool with that preview\'s version and content_hash.')]
class MailBuilderServer extends Server
{
    protected array $tools = [
        GetGuideTool::class,
        GetTemplateTool::class,
        SaveTemplateTool::class,
        PreviewTemplateTool::class,
        PublishTemplateTool::class,
    ];
}
