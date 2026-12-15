<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Tapp\FilamentMailBuilder\Linting\LintFailed;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

#[IsIdempotent]
#[Description('Save a full email HTML document as a new draft version. Never changes what recipients get. Lint errors reject the save. Saving identical content returns the existing version.')]
class SaveTemplateTool extends Tool
{
    public function handle(Request $request, TemplateVersions $versions): Response|ResponseFactory
    {
        try {
            $saved = $versions->save(
                (string) $request->get('key'),
                (string) $request->get('subject'),
                (string) $request->get('html'),
                filled($request->get('note')) ? (string) $request->get('note') : null,
                is_numeric($request->user()?->getAuthIdentifier()) ? (int) $request->user()->getAuthIdentifier() : null,
            );
        } catch (LintFailed $exception) {
            return Response::error("Not saved. Fix these lint errors:\n- ".implode("\n- ", $exception->result->errors));
        } catch (InvalidArgumentException $exception) {
            return Response::error($exception->getMessage());
        } catch (QueryException $exception) {
            report($exception);

            return Response::error('Not saved. The database refused the write, so save again.');
        }

        return Response::structured([
            'key' => (string) $request->get('key'),
            'version' => $saved->version->number,
            'content_hash' => $saved->version->content_hash,
            'status' => $saved->version->isPublished() ? 'published' : 'draft',
            'created' => $saved->created,
            'warnings' => $saved->warnings,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Template key from get-guide-tool.')->required(),
            'subject' => $schema->string()->description('Subject line. May use {{ variables }}.')->required(),
            'html' => $schema->string()->description('Complete email HTML document. Use {{ variable }} placeholders for app data.')->required(),
            'note' => $schema->string()->description('Short note about what changed in this version.'),
        ];
    }
}
