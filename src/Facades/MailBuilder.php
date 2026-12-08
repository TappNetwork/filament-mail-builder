<?php

namespace Tapp\FilamentMailBuilder\Facades;

use Illuminate\Support\Facades\Facade;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Rendering\RenderedEmail;

/**
 * @method static bool isPublished(string $key)
 * @method static EmailTemplateVersion published(string $key)
 * @method static RenderedEmail render(string $key, array $data = [])
 * @method static TemplateMailable mailable(string $key, array $data = [])
 * @method static \Illuminate\Contracts\Mail\Mailable send(string $key, mixed $notifiable, array $data = [])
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
