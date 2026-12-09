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
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

#[IsIdempotent]
#[Description('Make a saved version the one recipients get. Requires the content_hash of the preview the user approved, and fails if the version has different content. Publishing an older version rolls back.')]
class PublishTemplateTool extends Tool
{
    public function handle(Request $request, TemplateVersions $versions): Response|ResponseFactory
    {
        $ability = (string) config('filament-mail-builder.mcp.publish_ability', 'mail-builder:publish');
        $user = $request->user();
        $token = $user !== null && method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;

        if ($token === null) {
            return Response::error("Publishing needs a Sanctum token that carries the {$ability} ability.");
        }

        // Not tokenCan(): a wildcard token must not publish by accident.
        if (! in_array($ability, (array) ($token->abilities ?? []), true)) {
            return Response::error("This token cannot publish. It needs the {$ability} ability.");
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
