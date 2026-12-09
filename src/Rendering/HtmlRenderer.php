<?php

namespace Tapp\FilamentMailBuilder\Rendering;

use Tapp\FilamentMailBuilder\Preview\PreviewVariables;

/**
 * Turns a saved or draft template into what a recipient gets. The HTML is sent as written,
 * so the only change between preview and send is the variable values.
 */
class HtmlRenderer
{
    public function __construct(
        protected VariableInterpolator $interpolator = new VariableInterpolator,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function render(string $subject, string $html, array $data): RenderedEmail
    {
        $html = $this->neutralizeUrls($this->interpolator->interpolate($html, $data, escape: true));

        return new RenderedEmail(
            subject: $this->interpolator->interpolate($subject, $data, escape: false),
            html: $html,
            text: $this->plainText($html),
        );
    }

    /**
     * Renders for a reviewer. The text part is built without the highlight, so it matches what a send produces. Variables in the body's text are wrapped in a highlight; variables in attributes, the
     * head and the subject stay plain, because markup there would break the email or show up as text.
     *
     * @param  array<string, mixed>  $data
     */
    public function preview(string $subject, string $html, array $data, PreviewVariables $variables): RenderedEmail
    {
        $shown = $this->neutralizeUrls($this->interpolator->highlight($html, $data, $variables));
        $unmarked = $variables === PreviewVariables::Raw ? $html : $this->neutralizeUrls($this->interpolator->interpolate($html, $data, escape: true));

        return new RenderedEmail(
            subject: $variables === PreviewVariables::Raw ? $subject : $this->interpolator->interpolate($subject, $data, escape: false),
            html: $shown,
            text: $this->plainText($unmarked),
        );
    }

    /**
     * A variable inside href or src can still change the scheme, and escaping does not stop that.
     * Disallowed schemes become a harmless anchor.
     */
    protected function neutralizeUrls(string $html): string
    {
        return (string) preg_replace_callback(
            UrlPolicy::ATTRIBUTE_PATTERN,
            fn (array $matches): string => UrlPolicy::allows(UrlPolicy::decode(UrlPolicy::rawValue($matches))) ? $matches[0] : $matches[1].'"#"',
            $html
        );
    }

    public function plainText(string $html): string
    {
        $text = (string) preg_replace('#<(head|style|script|title)\b[^>]*>.*?</\1>#is', '', $html);
        $text = (string) preg_replace('#<[^>]+display\s*:\s*none[^>]*>.*?</(div|span)>#is', '', $text);
        $text = (string) preg_replace_callback(
            '#<a\b[^>]*href\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>#is',
            function (array $matches): string {
                $label = trim(strip_tags($matches[3]));
                $url = trim($matches[2]);

                return $label === '' || $label === $url ? $url : "{$label} ({$url})";
            },
            $text
        );
        $text = (string) preg_replace('#<br\s*/?>#i', "\n", $text);
        $text = (string) preg_replace('#</(p|div|tr|table|h[1-6]|li|ul|ol)>#i', "\n\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('/[ \t\x{00A0}]+/u', ' ', $text);
        $text = (string) preg_replace('/ *\n */', "\n", $text);
        $text = (string) preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }
}
