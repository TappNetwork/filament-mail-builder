<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Tapp\FilamentMailBuilder\Mcp\Tools\Concerns\RequiresPublishAbility;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

#[IsDestructive]
#[Description('Delete one saved version (pass version), or every saved version of a template (omit version). Deleting a version that was ever published, or a whole template, needs a token with the publish ability. Refuses to delete the live version, so recipients never lose an email. Call unpublish-template-tool first to delete a live one. Deleting every version removes the template from the admin until a new version is saved.')]
class DeleteTemplateTool extends Tool
{
    use RequiresPublishAbility;

    public function handle(Request $request, TemplateVersions $versions): Response|ResponseFactory
    {
        $key = (string) $request->get('key');
        $number = $request->get('version');

        // A version that was ever published is a rollback target, and a whole template holds them, so removing either
        // takes the same token that can change what recipients get. Never-published drafts are the designer's own.
        $denied = is_numeric($number)
            ? ($versions->find($key, (int) $number)?->published_at !== null
                ? $this->publishAbilityError($request, 'delete a version that was published', 'Deleting a version that was published')
                : null)
            : $this->publishAbilityError($request, 'delete a whole template', 'Deleting a whole template');

        if ($denied) {
            return $denied;
        }

        try {
            if (is_numeric($number)) {
                $remaining = $versions->deleteVersion($key, (int) $number);

                return Response::structured([
                    'key' => $key,
                    'deleted' => 'version',
                    'version' => (int) $number,
                    'remaining_versions' => $remaining,
                ]);
            }

            $versions->deleteTemplate($key);
        } catch (InvalidArgumentException $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::structured([
            'key' => $key,
            'deleted' => 'template',
            'remaining_versions' => 0,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Template key.')->required(),
            'version' => $schema->integer()->description('Version number to delete. Omit to delete every saved version of the template.'),
        ];
    }
}
