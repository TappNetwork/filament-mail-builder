<?php

namespace Tapp\FilamentMailBuilder\Preview;

interface ScreenshotDriver
{
    /**
     * A full-page PNG of the HTML at the given viewport width.
     *
     * @throws PreviewUnavailable
     */
    public function png(string $html, int $width): string;
}
