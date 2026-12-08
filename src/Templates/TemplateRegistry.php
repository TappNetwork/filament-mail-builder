<?php

namespace Tapp\FilamentMailBuilder\Templates;

use InvalidArgumentException;

/**
 * Template keys come from `filament-mail-builder.templates`, so an agent can only design emails the app sends.
 */
class TemplateRegistry
{
    /**
     * @return array<string, TemplateDefinition>
     */
    public function all(): array
    {
        $definitions = [];

        foreach ($this->configured() as $key => $config) {
            $definitions[(string) $key] = $this->parse((string) $key, (array) $config);
        }

        return $definitions;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->configured());
    }

    /**
     * Keys contain dots, so read the array whole instead of through dot notation.
     *
     * @return array<array-key, mixed>
     */
    protected function configured(): array
    {
        return (array) config('filament-mail-builder.templates', []);
    }

    public function get(string $key): TemplateDefinition
    {
        if (! $this->has($key)) {
            throw new InvalidArgumentException("Email template [{$key}] is not registered in filament-mail-builder.templates.");
        }

        return $this->parse($key, (array) $this->configured()[$key]);
    }

    /**
     * @param  array<array-key, mixed>  $config
     */
    protected function parse(string $key, array $config): TemplateDefinition
    {
        $variables = [];

        foreach ((array) ($config['variables'] ?? []) as $name => $variable) {
            $variable = (array) $variable;
            $variables[(string) $name] = [
                'description' => (string) ($variable['description'] ?? ''),
                'sample' => (string) ($variable['sample'] ?? ''),
            ];
        }

        return new TemplateDefinition(
            key: $key,
            name: (string) ($config['name'] ?? $key),
            description: (string) ($config['description'] ?? ''),
            variables: $variables,
        );
    }
}
