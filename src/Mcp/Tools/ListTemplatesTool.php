<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Tapp\FilamentMailBuilder\Mcp\Concerns\SerializesTemplates;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;

#[Description('List email templates (key, name, subject). Optional search filters by key or name.')]
class ListTemplatesTool extends Tool
{
    use SerializesTemplates;

    public function handle(Request $request): Response
    {
        $search = $request->get('search');

        $templates = EmailTemplate::query()
            ->when(filled($search), function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('key', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('key')
            ->get()
            ->map(fn (EmailTemplate $template): array => [
                'id' => $template->id,
                'key' => $template->key,
                'name' => $template->name,
                'subject' => $template->subject,
            ])
            ->all();

        return Response::text(json_encode(['templates' => $templates], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()
                ->description('Optional case-insensitive filter on key or name.'),
        ];
    }
}
