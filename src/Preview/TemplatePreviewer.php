<?php

namespace Tapp\FilamentMailBuilder\Preview;

use Tapp\FilamentMailBuilder\Linting\HtmlLinter;
use Tapp\FilamentMailBuilder\Rendering\ContentHash;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;
use Tapp\FilamentMailBuilder\Templates\TemplateDefinition;

/**
 * Renders a template with the key's sample data and captures it as a PNG. Variables are highlighted, or shown as
 * raw tags, so reviewers can see what the app fills in. Sending never goes through here.
 */
class TemplatePreviewer
{
    public function __construct(
        protected HtmlRenderer $renderer,
        protected HtmlLinter $linter,
        protected PreviewScreenshots $screenshots,
        protected PreviewLinks $links,
    ) {}

    /**
     * @param  array<string, mixed>  $sampleData  overrides for the key's sample values. A preview with overrides gets no signed link, so real data never sits in the cache.
     */
    public function preview(
        TemplateDefinition $definition,
        string $subject,
        string $html,
        array $sampleData = [],
        ?int $width = null,
        bool $withImage = true,
        PreviewVariables $variables = PreviewVariables::Highlighted,
    ): TemplatePreview {
        $subject = ContentHash::normalize($subject);
        $html = ContentHash::normalize($html);
        $rendered = $this->renderer->preview($subject, $html, array_merge($definition->sampleData(), $sampleData), $variables);

        $png = null;
        $reason = null;

        if ($withImage) {
            try {
                $png = $this->screenshots->png($rendered->html, $width);
            } catch (PreviewUnavailable $exception) {
                $reason = $exception->getMessage();
            }
        }

        return new TemplatePreview(
            rendered: $rendered,
            contentHash: ContentHash::of($subject, $html),
            url: $sampleData === [] ? $this->links->create($rendered->html) : null,
            lint: $this->linter->lint($definition, $subject, $html),
            png: $png,
            imageUnavailableReason: $reason,
        );
    }
}
