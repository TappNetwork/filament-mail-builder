<?php

namespace Tapp\FilamentMailBuilder\Templates;

/**
 * What the app promises for one template key: its label and the variables it fills at send time.
 */
final readonly class TemplateDefinition
{
    /**
     * @param  array<string, array{description: string, sample: string}>  $variables
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $description,
        public array $variables,
    ) {}

    /**
     * @return array<string, string>
     */
    public function sampleData(): array
    {
        return array_map(fn (array $variable): string => $variable['sample'], $this->variables);
    }

    public function declares(string $variable): bool
    {
        return array_key_exists($variable, $this->variables);
    }
}
