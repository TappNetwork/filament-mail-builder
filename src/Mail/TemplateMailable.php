<?php

namespace Tapp\FilamentMailBuilder\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Rendering\TemplateRenderer;

class TemplateMailable extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @var array{subject: string, preview_text: string, html: string, text: string}
     */
    public array $rendered;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public EmailTemplate $template,
        public array $data = [],
    ) {
        $this->rendered = app(TemplateRenderer::class)->render($template, $data);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->rendered['subject'],
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->rendered['html'],
            text: 'filament-mail-builder::mail.text',
            with: [
                'textBody' => $this->rendered['text'],
            ],
        );
    }
}
