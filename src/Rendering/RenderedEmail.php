<?php

namespace Tapp\FilamentMailBuilder\Rendering;

final readonly class RenderedEmail
{
    public function __construct(
        public string $subject,
        public string $html,
        public string $text,
    ) {}
}
