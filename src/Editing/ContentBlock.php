<?php

namespace Tapp\FilamentMailBuilder\Editing;

/**
 * One movable block of the content list. Its source bytes are split so only the text and the button link change:
 * lead . before . href . middle . text . after, where lead is the whitespace before the block.
 */
final readonly class ContentBlock
{
    public function __construct(
        public BlockKind $kind,
        public string $lead,
        public string $raw,
        public string $before,
        public ?string $href,
        public string $middle,
        public string $text,
        public string $after,
    ) {}

    /** The link as a person typed it, with entities decoded. */
    public function link(): ?string
    {
        return $this->href === null ? null : html_entity_decode($this->href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function allowsLinks(): bool
    {
        return $this->kind !== BlockKind::Button;
    }

    public function render(string $text, ?string $href): string
    {
        return $this->before.($href ?? '').$this->middle.$text.$this->after;
    }
}
