<?php

namespace Tapp\FilamentMailBuilder\Preview;

use Spatie\Browsershot\Browsershot;
use Throwable;

/**
 * Local and dev driver. Requires Node, Puppeteer, and spatie/browsershot. Laravel Cloud cannot run it.
 */
final class BrowsershotScreenshotDriver implements ScreenshotDriver
{
    public static function installed(): bool
    {
        return class_exists(Browsershot::class);
    }

    public function png(string $html, int $width): string
    {
        if (! self::installed()) {
            throw new PreviewUnavailable(
                'Preview driver [browsershot] requires spatie/browsershot. '.
                'Install it or set the Cloudflare credentials.'
            );
        }

        try {
            return Browsershot::html($html)
                ->noSandbox()
                ->disableJavascript()
                ->windowSize($width, 800)
                ->deviceScaleFactor(1)
                ->fullPage()
                ->setScreenshotType('png')
                ->screenshot();
        } catch (Throwable $exception) {
            throw new PreviewUnavailable('Browsershot failed to capture the preview: '.$exception->getMessage(), previous: $exception);
        }
    }
}
