<?php

namespace Tapp\FilamentMailBuilder\Linting;

use InvalidArgumentException;

class LintFailed extends InvalidArgumentException
{
    public function __construct(public readonly LintResult $result)
    {
        parent::__construct('Email HTML failed the lint: '.implode(' ', $result->errors));
    }
}
