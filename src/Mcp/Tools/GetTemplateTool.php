<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

#[IsReadOnly]
#[Description('Read one version of a template (the newest by default): subject, HTML, content_hash and whether it is published, plus the version history.')]
class GetTemplateTool extends Tool
{
    public function handle(Request $request, TemplateVersions $versions): Response|ResponseFactory
    {
        $key = (string) $request->get('key');
        $number = $request->get('version');
        $version = $versions->find($key, is_numeric($number) ? (int) $number : null);

        if (! $version) {
            return Response::error(is_numeric($number)
                ? "Email template [{$key}] has no version {$number}."
                : "Email template [{$key}] has no saved versions yet. Design one and call save-template-tool.");
        }

        $template = $version->template;

        return Response::structured([
            'key' => $template->key,
            'name' => $template->name,
            'version' => $version->number,
            'status' => $version->isPublished() ? 'published' : 'draft',
            'content_hash' => $version->content_hash,
            'subject' => $version->subject,
            'html' => $version->html,
            'note' => $version->note,
            'history' => $template->versions()->get()->map(fn (EmailTemplateVersion $item): array => [
                'version' => $item->number,
                'status' => $item->id === $template->published_version_id ? 'published' : 'draft',
                'content_hash' => $item->content_hash,
                'note' => $item->note,
                'created_at' => $item->created_at?->toIso8601String(),
                'published_at' => $item->published_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Template key.')->required(),
            'version' => $schema->integer()->description('Version number. Defaults to the newest version.'),
        ];
    }
}
