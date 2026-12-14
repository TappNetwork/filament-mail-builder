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
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Support\ThemeSchema;

#[IsIdempotent]
#[Description('Change brand theme fields. Send only the fields to change. Same rules as the Brand theme page. The theme is guidance for new designs plus the required footer: it does not re-render saved versions, but every later save must contain the footer text. Needs a token with the publish ability.')]
class SaveThemeTool extends Tool
{
    use RequiresPublishAbility;

    public function handle(Request $request, ThemeRepository $themes): Response|ResponseFactory
    {
        if ($denied = $this->publishAbilityError($request, 'save the theme', 'Saving the theme')) {
            return $denied;
        }

        $changes = $request->all();

        if ($changes === []) {
            return Response::error('Send at least one theme field. Call get-theme-tool for the list.');
        }

        try {
            $theme = $themes->update($changes);
        } catch (InvalidArgumentException $exception) {
            return Response::error('Theme not saved. '.$exception->getMessage());
        }

        return Response::structured([
            'theme' => $theme,
            'changed_fields' => array_keys($changes),
            'warnings' => ThemeSchema::validate($changes)['warnings'],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return array_map(
            fn (array $field) => ($field['type'] === 'integer' ? $schema->integer() : $schema->string())->description($field['description']),
            ThemeSchema::definition(),
        );
    }
}
