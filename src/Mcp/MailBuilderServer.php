<?php

namespace Tapp\FilamentMailBuilder\Mcp;

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Tapp\FilamentMailBuilder\Mcp\Tools\DeleteTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetGuideTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\GetThemeTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PreviewTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\PublishTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\SaveTemplateTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\SaveThemeTool;
use Tapp\FilamentMailBuilder\Mcp\Tools\UnpublishTemplateTool;

#[Name('Mail Builder')]
#[Version('0.3.0')]
#[Instructions('Design transactional emails as full HTML with the user. Call get-guide-tool first. Iterate with preview-template-tool and show the user the PNG. Save with save-template-tool; saves are drafts and never reach recipients. Only after the user approves a preview, call publish-template-tool with that preview\'s version and content_hash. To change an email, save a new version. To retire one, call unpublish-template-tool, then delete-template-tool. Use theme tags like {{ theme.button_background }} and {{ theme.footer }} instead of copying brand values, so theme changes reach live email. Read and change the brand theme with get-theme-tool and save-theme-tool. The admin displays templates; template changes go through these tools.')]
class MailBuilderServer extends Server
{
    protected array $tools = [
        GetGuideTool::class,
        GetTemplateTool::class,
        SaveTemplateTool::class,
        PreviewTemplateTool::class,
        PublishTemplateTool::class,
        UnpublishTemplateTool::class,
        DeleteTemplateTool::class,
        GetThemeTool::class,
        SaveThemeTool::class,
    ];
}
