<?php

namespace Tapp\FilamentMailBuilder\Editing;

/**
 * One block of client-editable text in a template's HTML: the bytes between an element's open and close tags.
 */
final readonly class TextRegion
{
    public function __construct(
        public string $key,
        public string $label,
        public string $tag,
        public int $start,
        public int $end,
        public string $inner,
    ) {}

    /** A link's label can't hold another link. */
    public function allowsLinks(): bool
    {
        return $this->tag !== 'a';
    }

    public function excerpt(): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($this->inner), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return mb_strlen($text) > 60 ? mb_substr($text, 0, 60).'…' : $text;
    }
}
