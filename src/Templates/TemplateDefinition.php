<?php

namespace Tapp\FilamentMailBuilder\Templates;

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
        return new self($class::key(), $class::name(), $class::description(), $class::variables());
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
