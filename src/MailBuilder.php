<?php

namespace Tapp\FilamentMailBuilder;

use Illuminate\Contracts\Mail\Mailable as MailableContract;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Rendering\TemplateRenderer;

class MailBuilder
{
    public function __construct(
        protected TemplateRenderer $renderer = new TemplateRenderer,
    ) {}

    public function find(string $key): EmailTemplate
    {
        $template = EmailTemplate::query()->where('key', $key)->first();

        if (! $template) {
            throw new InvalidArgumentException("Email template [{$key}] was not found.");
        }

        return $template;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{subject: string, preview_text: string, html: string, text: string}
     */
    public function render(string $key, array $data = []): array
    {
        return $this->renderer->render($this->find($key), $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function mailable(string $key, array $data = []): TemplateMailable
    {
        return new TemplateMailable($this->find($key), $data);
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
