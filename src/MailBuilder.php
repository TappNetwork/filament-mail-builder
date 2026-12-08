<?php

namespace Tapp\FilamentMailBuilder;

use Illuminate\Contracts\Mail\Mailable as MailableContract;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;
use Tapp\FilamentMailBuilder\Rendering\RenderedEmail;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

/**
 * The send API. It only ever reads the published version, so drafts never reach a recipient.
 */
class MailBuilder
{
    public function __construct(
        protected TemplateVersions $versions,
        protected HtmlRenderer $renderer,
    ) {}

    public function isPublished(string $key): bool
    {
        return $this->versions->published($key) !== null;
    }

    public function published(string $key): EmailTemplateVersion
    {
        return $this->versions->published($key)
            ?? throw new InvalidArgumentException("Email template [{$key}] has no published version.");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function render(string $key, array $data = []): RenderedEmail
    {
        $version = $this->published($key);

        return $this->renderer->render($version->subject, $version->html, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function mailable(string $key, array $data = []): TemplateMailable
    {
        return new TemplateMailable($this->published($key), $data);
    }

    /**
     * @param  mixed  $notifiable  string|array|\Illuminate\Support\Collection
     * @param  array<string, mixed>  $data
     */
    public function send(string $key, mixed $notifiable, array $data = []): MailableContract
    {
        $mailable = $this->mailable($key, $data);

        Mail::to($notifiable)->send($mailable);

        return $mailable;
    }
}
