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

#[Description('Create an email template from key, subject, variables, and structured blocks. Prefer validate_template first.')]
class CreateTemplateTool extends Tool
{
    use SerializesTemplates;

    public function handle(Request $request): Response
    {
        try {
            $attributes = $this->templateAttributes($request->all());
        } catch (Throwable $exception) {
            return Response::error($exception->getMessage());
        }

        $validation = app(TemplateValidator::class)->validate($attributes);

        if (! $validation['valid']) {
            return Response::error('Validation failed: '.implode(' ', $validation['errors']));
        }

        if (EmailTemplate::query()->where('key', $attributes['key'] ?? null)->exists()) {
            return Response::error('A template with that key already exists. Use update_template instead.');
        }

        $template = EmailTemplate::query()->create([
            'key' => $attributes['key'],
            'name' => $attributes['name'],
            'subject' => $attributes['subject'],
            'preview_text' => $attributes['preview_text'] ?? null,
            'variables' => $attributes['variables'] ?? [],
            'blocks' => $attributes['blocks'] ?? [],
        ]);

        $payload = [
            'template' => $this->serializeTemplate($template),
            'warnings' => $validation['warnings'],
        ];

        return Response::text(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->description('Unique machine key.')->required(),
            'name' => $schema->string()->description('Human label.')->required(),
            'subject' => $schema->string()->description('Subject line; may include {{ variables }}.')->required(),
            'preview_text' => $schema->string()->description('Inbox preview / preheader text.'),
            'variables_json' => $schema->string()->description('JSON array of {name, default} objects.'),
            'blocks_json' => $schema->string()->description('JSON array of block objects. See block-model resource.')->required(),
        ];
    }
}
