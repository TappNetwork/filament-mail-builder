<?php

namespace Tapp\FilamentMailBuilder\Preview;

/**
 * How a preview shows template variables. Sent mail never uses either: it always gets plain values.
 */
enum PreviewVariables: string
{
    /** Sample values, marked so reviewers can see what the app fills in. */
    case Highlighted = 'highlighted';

    /** The `{{ name }}` tags as written, marked the same way. */
    case Raw = 'raw';
}
