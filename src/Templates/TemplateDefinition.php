<?php

namespace Tapp\FilamentMailBuilder\Templates;

use InvalidArgumentException;

/**
 * What the app promises for one template key: its label and the variables it fills at send time.
 */
final readonly class TemplateDefinition
{
    /**
     * @param  array<string, TemplateVariable>  $variables
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $description,
        public array $variables,
    ) {}

    /**
     * @param  class-string<MailTemplate>  $class
     */
    public static function of(string $class): self
    {
        $variables = $class::variables();

        foreach ($variables as $name => $variable) {
            if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', (string) $name) !== 1) {
                throw new InvalidArgumentException("{$class} declares variable [{$name}]. Names may only use letters, digits and underscores, and must not start with a digit.");
            }

            if (! $variable instanceof TemplateVariable) {
                throw new InvalidArgumentException("{$class}::variables() must map each name to a ".TemplateVariable::class.'; ['.$name.'] is not one.');
            }
        }

        return new self($class::key(), $class::name(), $class::description(), $variables);
    }

    /**
     * @return array<string, string>
     */
    public function sampleData(): array
    {
        return array_map(fn (TemplateVariable $variable): string => $variable->sample, $this->variables);
    }

    public function declares(string $variable): bool
    {
        return array_key_exists($variable, $this->variables);
    }
}
