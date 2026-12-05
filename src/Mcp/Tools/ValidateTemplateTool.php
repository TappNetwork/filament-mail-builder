<?php

namespace Tapp\FilamentMailBuilder\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Tapp\FilamentMailBuilder\Mcp\Concerns\SerializesTemplates;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Support\TemplateValidator;
use Throwable;

#[Description('Validate a template payload (or an existing key) against the block model and variable rules without saving.')]
class ValidateTemplateTool extends Tool
{
    use SerializesTemplates;

    public function handle(Request $request): Response
    {
        $payload = [];

        if (filled($request->get('key')) && blank($request->get('blocks_json'))) {
            $template = EmailTemplate::query()->where('key', $request->get('key'))->first();

            if (! $template) {
                return Response::error('Email template ['.$request->get('key').'] was not found.');
            }

            $payload = $this->serializeTemplate($template);
        } else {
            try {
                $payload = $this->templateAttributes($request->all());
            } catch (Throwable $exception) {
                return Response::error($exception->getMessage());
            }

            if (! isset($payload['key']) && filled($request->get('key'))) {
                $payload['key'] = $request->get('key');
            }
        }

        $result = app(TemplateValidator::class)->validate($payload);

        return Response::text(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Existing key to validate, or the key for a draft payload.'),
            'name' => $schema->string(),
            'subject' => $schema->string(),
            'preview_text' => $schema->string(),
            'variables_json' => $schema->string()->description('JSON array of {name, default} objects.'),
            'blocks_json' => $schema->string()->description('JSON array of block objects.'),
        ];
    }
}
