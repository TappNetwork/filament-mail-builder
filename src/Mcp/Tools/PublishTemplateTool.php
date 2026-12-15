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
#[Description('Make a saved version the one recipients get. Requires the content_hash of the preview the user approved, and fails if the version has different content. Publishing an older version rolls back.')]
class PublishTemplateTool extends Tool
{
    use RequiresPublishAbility;

    public function handle(Request $request, TemplateVersions $versions): Response|ResponseFactory
    {
        if ($denied = $this->publishAbilityError($request, 'publish', 'Publishing')) {
            return $denied;
        }

        $key = (string) $request->get('key');

        try {
            $version = $versions->publish($key, (int) $request->get('version'), (string) $request->get('content_hash'));
        } catch (InvalidArgumentException $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::structured([
            'key' => $key,
            'version' => $version->number,
            'content_hash' => $version->content_hash,
            'status' => 'published',
            'published_at' => $version->published_at?->toIso8601String(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Template key.')->required(),
            'version' => $schema->integer()->description('Version number to publish.')->required(),
            'content_hash' => $schema->string()->description('content_hash from the preview the user approved.')->required(),
        ];
    }
}
