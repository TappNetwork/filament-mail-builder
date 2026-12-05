<?php

namespace Tapp\FilamentMailBuilder\Mcp\Concerns;

use Tapp\FilamentMailBuilder\Models\EmailTemplate;

trait SerializesTemplates
{
    /**
     * @return array<string, mixed>
     */
    protected function serializeTemplate(EmailTemplate $template): array
    {
        return [
            'id' => $template->id,
            'key' => $template->key,
            'name' => $template->name,
            'subject' => $template->subject,
            'preview_text' => $template->preview_text,
            'variables' => $template->variables ?? [],
            'blocks' => $template->blocks ?? [],
            'updated_at' => optional($template->updated_at)?->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{key?: string, name?: string, subject?: string, preview_text?: string|null, variables?: array<int, mixed>, blocks?: array<int, mixed>}
     */
    protected function templateAttributes(array $arguments): array
    {
        $attributes = [];

        foreach (['key', 'name', 'subject', 'preview_text'] as $field) {
            if (array_key_exists($field, $arguments)) {
                $attributes[$field] = $arguments[$field];
            }
        }

        if (array_key_exists('variables_json', $arguments)) {
            $attributes['variables'] = $this->decodeJsonArray((string) $arguments['variables_json'], 'variables_json');
        } elseif (array_key_exists('variables', $arguments) && is_array($arguments['variables'])) {
            $attributes['variables'] = $arguments['variables'];
        }

        if (array_key_exists('blocks_json', $arguments)) {
            $attributes['blocks'] = $this->decodeJsonArray((string) $arguments['blocks_json'], 'blocks_json');
        } elseif (array_key_exists('blocks', $arguments) && is_array($arguments['blocks'])) {
            $attributes['blocks'] = $arguments['blocks'];
        }

        return $attributes;
    }

    /**
     * @return list<mixed>
     */
    protected function decodeJsonArray(string $json, string $label): array
    {
        if (trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            throw new \InvalidArgumentException("{$label} must be a JSON array.");
        }

        return array_values($decoded);
    }
}
