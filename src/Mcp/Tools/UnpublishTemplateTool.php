<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Tapp\FilamentMailBuilder\Mcp\Tools\Concerns\RequiresPublishAbility;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

#[IsIdempotent]
#[Description('Take a template off the air: no version is live, so the app stops sending this email. Keeps every saved version, so publish-template-tool can put one back. Does nothing when no version is live.')]
class UnpublishTemplateTool extends Tool
{
    use RequiresPublishAbility;

    public function handle(Request $request, TemplateVersions $versions): Response|ResponseFactory
    {
        if ($denied = $this->publishAbilityError($request, 'unpublish', 'Unpublishing')) {
            return $denied;
        }

        $key = (string) $request->get('key');

        try {
            $previous = $versions->unpublish($key);
        } catch (InvalidArgumentException $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::structured([
            'key' => $key,
            'status' => 'unpublished',
            'previously_published_version' => $previous?->number,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Template key.')->required(),
        ];
    }
}
