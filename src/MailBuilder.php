<?php

namespace Tapp\FilamentMailBuilder;

use Illuminate\Contracts\Mail\Mailable as MailableContract;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use LogicException;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;
use Tapp\FilamentMailBuilder\Rendering\RenderedEmail;
use Tapp\FilamentMailBuilder\Templates\MailTemplate;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

/**
 * The send API. It only ever reads the published version, so drafts never reach a recipient.
 */
class MailBuilder
{
    public function __construct(
        protected TemplateVersions $versions,
        protected HtmlRenderer $renderer,
        protected TemplateRegistry $registry,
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

    public function render(MailTemplate $template): RenderedEmail
    {
        $version = $this->published($template::key());

        return $this->renderer->render($version->subject, $version->html, $this->dataFor($template));
    }

    public function mailable(MailTemplate $template): TemplateMailable
    {
        return new TemplateMailable($this->published($template::key()), $this->dataFor($template));
    }

    /**
     * @param  mixed  $notifiable  string|array|\Illuminate\Support\Collection
     */
    public function send(MailTemplate $template, mixed $notifiable): MailableContract
    {
        $mailable = $this->mailable($template);

        Mail::to($notifiable)->send($mailable);

        return $mailable;
    }

    /**
     * The published HTML may use any declared variable, so a template that leaves one out would send a blank.
     *
     * @return array<string, string>
     */
    protected function dataFor(MailTemplate $template): array
    {
        $definition = $this->registry->get($template::key());
        $data = $template->data();
        $declared = array_keys($definition->variables);
        $missing = array_diff($declared, array_keys($data));
        $extra = array_diff(array_keys($data), $declared);

        if ($missing !== [] || $extra !== []) {
            throw new LogicException(sprintf(
                '%s::data() must return exactly the declared variables. Missing: %s. Undeclared: %s.',
                $template::class,
                implode(', ', $missing) ?: 'none',
                implode(', ', $extra) ?: 'none',
            ));
        }

        return $data;
    }
}
