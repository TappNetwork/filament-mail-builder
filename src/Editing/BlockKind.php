<?php

namespace Tapp\FilamentMailBuilder\Editing;

enum BlockKind: string
{
    case Heading = 'heading';
    case Paragraph = 'paragraph';
    case Button = 'button';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Markup for a new block when the template has none of this kind to copy. Matches the package's themed layout. */
    public function fallback(): ContentBlock
    {
        return match ($this) {
            self::Heading => new ContentBlock($this, '', '', '<h1 style="margin:0 0 16px;font-size:24px;line-height:32px;">', null, '', '', '</h1>'),
            self::Paragraph => new ContentBlock($this, '', '', '<p style="margin:0 0 16px;">', null, '', '', '</p>'),
            self::Button => new ContentBlock(
                $this, '', '',
                '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td style="background-color:{{ theme.button_background }};border-radius:6px;"><a href="',
                '',
                '" style="display:inline-block;padding:12px 24px;color:{{ theme.button_text }};text-decoration:none;font-weight:bold;">',
                '',
                '</a></td></tr></table>',
            ),
        };
    }
}
