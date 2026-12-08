<?php

namespace Tapp\FilamentMailBuilder\Preview;

use InvalidArgumentException;

/**
 * Picks the screenshot driver the way the Filament LMS certificate PDFs do: an explicit driver always wins,
 * Cloudflare when its credentials are set, Browsershot when it is installed, otherwise no image.
 */
class PreviewScreenshots
{
    public const NONE = 'none';

    public function driverName(): string
    {
        $configured = config('filament-mail-builder.preview.driver');

        if (is_string($configured) && trim($configured) !== '') {
            return trim($configured);
        }

        return match (true) {
            CloudflareCredentials::fromConfig()->complete() => 'cloudflare',
            BrowsershotScreenshotDriver::installed() => 'browsershot',
            default => self::NONE,
        };
    }

    public function driver(?string $name = null): ScreenshotDriver
    {
        $name ??= $this->driverName();

        return match ($name) {
            'cloudflare' => app(CloudflareScreenshotDriver::class),
            'browsershot' => app(BrowsershotScreenshotDriver::class),
            self::NONE => throw new PreviewUnavailable(
                'No preview driver is configured. Set CLOUDFLARE_ACCOUNT_ID and CLOUDFLARE_BROWSER_RENDERING_API_TOKEN, or install spatie/browsershot.'
            ),
            default => throw new InvalidArgumentException(
                "Unsupported preview driver [{$name}]. Use cloudflare, browsershot or none."
            ),
        };
    }

    /**
     * @throws PreviewUnavailable
     */
    public function png(string $html, ?int $width = null): string
    {
        return $this->driver()->png($html, $width ?? (int) config('filament-mail-builder.preview.width', 600));
    }
}
