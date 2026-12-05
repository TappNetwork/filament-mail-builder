<?php

namespace Tapp\FilamentMailBuilder\Facades;

use Illuminate\Support\Facades\Facade;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;

/**
 * @method static EmailTemplate find(string $key)
 * @method static array{subject: string, preview_text: string, html: string, text: string} render(string $key, array $data = [])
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
