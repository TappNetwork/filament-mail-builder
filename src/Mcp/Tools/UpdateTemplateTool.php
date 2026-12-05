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

#[Description('Update an existing email template by key. Only provided fields are changed. Prefer validate_template first.')]
class UpdateTemplateTool extends Tool
{
    use SerializesTemplates;

    public function handle(Request $request): Response
    {
        $key = (string) $request->get('key');
        $template = EmailTemplate::query()->where('key', $key)->first();

        if (! $template) {
            return Response::error("Email template [{$key}] was not found.");
        }

        try {
            $attributes = $this->templateAttributes($request->all());
        } catch (Throwable $exception) {
            return Response::error($exception->getMessage());
        }

        unset($attributes['key']);

        $candidate = array_merge($this->serializeTemplate($template), $attributes);
        $validation = app(TemplateValidator::class)->validate($candidate);

        if (! $validation['valid']) {
            return Response::error('Validation failed: '.implode(' ', $validation['errors']));
        }

        $template->fill($attributes);
        $template->save();

        $payload = [
            'template' => $this->serializeTemplate($template->fresh()),
            'warnings' => $validation['warnings'],
        ];

        return Response::text(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Existing template key.')->required(),
            'name' => $schema->string()->description('Human label.'),
            'subject' => $schema->string()->description('Subject line.'),
            'preview_text' => $schema->string()->description('Inbox preview / preheader text.'),
            'variables_json' => $schema->string()->description('JSON array of {name, default} objects.'),
            'blocks_json' => $schema->string()->description('JSON array of block objects.'),
        ];
    }
}
