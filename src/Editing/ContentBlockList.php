<?php

namespace Tapp\FilamentMailBuilder\Editing;

/**
 * The run of headings, paragraphs and buttons people may add, move and delete. Bytes outside [start, end) never change.
 */
final readonly class ContentBlockList
{
    /**
     * @param  list<ContentBlock>  $blocks
     */
    public function __construct(
        public int $start,
        public int $end,
        public array $blocks,
        public string $separator,
        public string $spacer,
    ) {}

    public function contains(TextRegion $region): bool
    {
        return $region->start >= $this->start && $region->end <= $this->end;
    }

    /** New blocks copy the first block of their kind, so they pick up this template's styling. */
    public function shellFor(BlockKind $kind): ContentBlock
    {
        foreach ($this->blocks as $block) {
            if ($block->kind === $kind) {
                return $block;
            }
        }

        return $kind->fallback();
    }
}
