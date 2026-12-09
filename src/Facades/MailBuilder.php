<?php

namespace Tapp\FilamentMailBuilder\Facades;

use Illuminate\Support\Facades\Facade;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Rendering\RenderedEmail;
use Tapp\FilamentMailBuilder\Templates\MailTemplate;

/**
 * @method static bool isPublished(string $key)
 * @method static EmailTemplateVersion published(string $key)
 * @method static RenderedEmail render(MailTemplate $template)
 * @method static TemplateMailable mailable(MailTemplate $template)
 * @method static \Illuminate\Contracts\Mail\Mailable send(MailTemplate $template, mixed $notifiable)
 *
 * @see \Tapp\FilamentMailBuilder\MailBuilder
 */
class MailBuilder extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Tapp\FilamentMailBuilder\MailBuilder::class;
    }
}
