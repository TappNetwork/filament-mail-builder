<?php

namespace Tapp\FilamentMailBuilder\Templates;

use InvalidArgumentException;

/**
 * Template keys come from the MailTemplate classes listed in `filament-mail-builder.templates`, so an agent can
 * only design emails the app sends.
 */
class TemplateRegistry
{
    /**
     * @return array<string, TemplateDefinition>
     */
    public function all(): array
    {
        $definitions = [];

        foreach ((array) config('filament-mail-builder.templates', []) as $class) {
            if (! is_string($class) || ! is_subclass_of($class, MailTemplate::class)) {
                throw new InvalidArgumentException('Each entry in filament-mail-builder.templates must be a class that implements '.MailTemplate::class.'.');
            }

            $definition = TemplateDefinition::of($class);

            if (array_key_exists($definition->key, $definitions)) {
                throw new InvalidArgumentException("Email template key [{$definition->key}] is declared by more than one class.");
            }

            $definitions[$definition->key] = $definition;
        }

        return $definitions;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function get(string $key): TemplateDefinition
    {
        return $this->all()[$key]
            ?? throw new InvalidArgumentException("Email template [{$key}] is not registered in filament-mail-builder.templates.");
    }
}
