<?php

namespace Tapp\FilamentMailBuilder\Filament;

use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Support\Facades\FilamentAsset;

/**
 * Lets a variable chip that is already in the text be dragged to another spot.
 */
final class VariablesRichContentPlugin implements RichContentPlugin
{
    public const ASSET = 'draggable-merge-tag';

    public const PACKAGE = 'tapp/filament-mail-builder';

    public function getTipTapPhpExtensions(): array
    {
        return [];
    }

    public function getTipTapJsExtensions(): array
    {
        return [FilamentAsset::getScriptSrc(self::ASSET, self::PACKAGE)];
    }

    public function getEditorTools(): array
    {
        return [];
    }

    public function getEditorActions(): array
    {
        return [];
    }
}
