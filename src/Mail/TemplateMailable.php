<?php

namespace Tapp\FilamentMailBuilder\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;
use Tapp\FilamentMailBuilder\Rendering\RenderedEmail;

class TemplateMailable extends Mailable
{
    use Queueable;
    use SerializesModels;

    public RenderedEmail $rendered;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public EmailTemplateVersion $version,
        public array $data = [],
    ) {
        $this->rendered = app(HtmlRenderer::class)->render($version->subject, $version->html, $data);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->rendered->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->rendered->html,
            text: 'filament-mail-builder::mail.text',
            with: [
                'textBody' => $this->rendered->text,
            ],
        );
    }
}
