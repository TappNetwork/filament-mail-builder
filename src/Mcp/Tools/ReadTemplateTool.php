<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Tapp\FilamentMailBuilder\Mcp\Concerns\SerializesTemplates;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;

#[Description('Read a single email template by key, including blocks and variables.')]
class ReadTemplateTool extends Tool
{
    use SerializesTemplates;

    public function handle(Request $request): Response
    {
        $key = (string) $request->get('key');
        $template = EmailTemplate::query()->where('key', $key)->first();

        if (! $template) {
            return Response::error("Email template [{$key}] was not found.");
        }

        return Response::text(json_encode(
            $this->serializeTemplate($template),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
        ));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()
                ->description('Template key, e.g. auth.welcome')
                ->required(),
        ];
    }
}
