<?php

namespace Tapp\FilamentMailBuilder\Templates;

use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;

final readonly class SavedVersion
{
    /**
     * @param  list<string>  $warnings
     */
    public function __construct(
        public EmailTemplateVersion $version,
        public bool $created,
        public array $warnings,
    ) {}
}
