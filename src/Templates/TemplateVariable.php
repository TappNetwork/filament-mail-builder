<?php

namespace Tapp\FilamentMailBuilder\Templates;

final readonly class TemplateVariable
{
    public function __construct(
        public string $description,
        public string $sample,
    ) {}
}
