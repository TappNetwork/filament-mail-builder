<?php

namespace Tapp\FilamentMailBuilder\Support;

use Illuminate\Support\Str;

class TemplateValidator
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{valid: bool, errors: list<string>, warnings: list<string>}
     */
    public function validate(array $payload): array
    {
        $errors = [];
        $warnings = [];

        if (blank($payload['key'] ?? null)) {
            $errors[] = 'key is required.';
        } elseif (! preg_match('/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/', (string) $payload['key'])) {
            $errors[] = 'key must be lowercase letters, numbers, dots, dashes, or underscores.';
        }

        if (blank($payload['name'] ?? null)) {
            $errors[] = 'name is required.';
        }

        if (blank($payload['subject'] ?? null)) {
            $errors[] = 'subject is required.';
        }

        $variables = $payload['variables'] ?? [];
        if (! is_array($variables)) {
            $errors[] = 'variables must be an array.';
            $variables = [];
        }

        $declared = [];
        foreach ($variables as $index => $variable) {
            if (! is_array($variable) || blank($variable['name'] ?? null)) {
                $errors[] = "variables[{$index}].name is required.";

                continue;
            }

            $name = (string) $variable['name'];
            if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
                $errors[] = "variables[{$index}].name `{$name}` is invalid.";
            }

            $declared[$name] = true;

            if (! array_key_exists('default', $variable)) {
                $warnings[] = "variables[{$index}] (`{$name}`) has no default; missing send data will become an empty string.";
            }
        }

        $blocks = $payload['blocks'] ?? [];
        if (! is_array($blocks)) {
            $errors[] = 'blocks must be an array.';
            $blocks = [];
        }

        $this->validateBlocks($blocks, $declared, $errors, $warnings, 'blocks');

        $used = $this->extractVariables(json_encode([
            'subject' => $payload['subject'] ?? '',
            'preview_text' => $payload['preview_text'] ?? '',
            'blocks' => $blocks,
        ]) ?: '');

        foreach ($used as $name) {
            if (! isset($declared[$name])) {
                $warnings[] = "Variable `{$name}` is used but not declared in variables.";
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  list<mixed>  $blocks
     * @param  array<string, bool>  $declared
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    protected function validateBlocks(array $blocks, array $declared, array &$errors, array &$warnings, string $path): void
    {
        $allowed = BlockSchema::types();

        foreach ($blocks as $index => $block) {
            $blockPath = "{$path}[{$index}]";

            if (! is_array($block)) {
                $errors[] = "{$blockPath} must be an object.";

                continue;
            }

            $type = $block['type'] ?? null;
            if (! is_string($type) || ! in_array($type, $allowed, true)) {
                $errors[] = "{$blockPath}.type must be one of: ".implode(', ', $allowed).'.';

                continue;
            }

            $data = $block['data'] ?? [];
            if (! is_array($data)) {
                $errors[] = "{$blockPath}.data must be an object.";

                continue;
            }

            match ($type) {
                'heading' => $this->requireString($data, 'text', $blockPath, $errors),
                'text', 'footer' => $this->requireString($data, 'html', $blockPath, $errors),
                'button' => $this->requireStrings($data, ['label', 'url'], $blockPath, $errors),
                'image' => $this->requireString($data, 'src', $blockPath, $errors),
                'columns' => $this->validateColumns($data, $declared, $errors, $warnings, $blockPath),
                default => null,
            };

            if (in_array($type, ['text', 'footer'], true) && isset($data['html']) && is_string($data['html'])) {
                if (Str::contains(Str::lower($data['html']), ['<script', '<iframe', 'javascript:'])) {
                    $errors[] = "{$blockPath}.data.html contains disallowed markup.";
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, bool>  $declared
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    protected function validateColumns(array $data, array $declared, array &$errors, array &$warnings, string $path): void
    {
        foreach (['left', 'right'] as $side) {
            $children = $data[$side] ?? [];
            if (! is_array($children)) {
                $errors[] = "{$path}.data.{$side} must be an array of blocks.";

                continue;
            }

            $this->validateBlocks($children, $declared, $errors, $warnings, "{$path}.data.{$side}");
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $errors
     */
    protected function requireString(array $data, string $field, string $path, array &$errors): void
    {
        if (! isset($data[$field]) || ! is_string($data[$field]) || $data[$field] === '') {
            $errors[] = "{$path}.data.{$field} is required.";
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     * @param  list<string>  $errors
     */
    protected function requireStrings(array $data, array $fields, string $path, array &$errors): void
    {
        foreach ($fields as $field) {
            $this->requireString($data, $field, $path, $errors);
        }
    }

    /**
     * @return list<string>
     */
    public function extractVariables(string $content): array
    {
        preg_match_all('/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/', $content, $matches);

        return array_values(array_unique($matches[1] ?? []));
    }
}
