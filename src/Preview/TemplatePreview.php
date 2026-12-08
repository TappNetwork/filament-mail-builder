<?php

namespace Tapp\FilamentMailBuilder\Preview;

use Tapp\FilamentMailBuilder\Linting\LintResult;
use Tapp\FilamentMailBuilder\Rendering\RenderedEmail;

final readonly class TemplatePreview
{
    public function __construct(
        public RenderedEmail $rendered,
        public string $contentHash,
        public ?string $url,
        public LintResult $lint,
        public ?string $png = null,
        public ?string $imageUnavailableReason = null,
    ) {}
}
