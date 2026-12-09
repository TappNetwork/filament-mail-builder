<?php

namespace Tapp\FilamentMailBuilder\Templates;

/**
 * One email the app sends. The class is the single source for its key, the variables agents may use,
 * their preview samples, and the real values at send time, so the design and the data cannot drift apart.
 *
 * List the class in `filament-mail-builder.templates`.
 */
interface MailTemplate
{
    public static function key(): string;

    public static function name(): string;

    public static function description(): string;

    /**
     * @return array<string, TemplateVariable>
     */
    public static function variables(): array;

    /**
     * The real value of every declared variable for this recipient.
     *
     * @return array<string, string>
     */
    public function data(): array;
}
