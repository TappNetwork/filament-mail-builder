<?php

namespace Tapp\FilamentMailBuilder\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;
use Tapp\FilamentMailBuilder\Support\BlockSchema;

#[Description('Block model, variables, and email-safe rules for designing templates that work with Laravel MailBuilder.')]
#[Uri('mail-builder://schema/block-model')]
#[MimeType('text/markdown')]
class BlockModelResource extends Resource
{
    public function handle(Request $request): Response
    {
        return Response::text(BlockSchema::agentGuideMarkdown());
    }
}
