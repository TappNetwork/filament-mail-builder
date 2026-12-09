<?php

namespace Tapp\FilamentMailBuilder\Preview;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Cloudflare Browser Run (formerly Browser Rendering). A plain HTTPS call, so it works on hosts that cannot run Chrome, such as Laravel Cloud.
 */
final class CloudflareScreenshotDriver implements ScreenshotDriver
{
    public function png(string $html, int $width): string
    {
        $credentials = CloudflareCredentials::fromConfig();

        if (! $credentials->complete()) {
            throw new PreviewUnavailable(
                'Preview driver [cloudflare] requires CLOUDFLARE_BROWSER_RENDERING_API_TOKEN '.
                '(preferred) or CLOUDFLARE_API_TOKEN, and CLOUDFLARE_ACCOUNT_ID.'
            );
        }

        $endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/browser-run/screenshot',
            $credentials->accountId
        );

        try {
            $response = Http::withToken($credentials->apiToken)
                ->accept('image/png')
                ->timeout((int) config('filament-mail-builder.preview.cloudflare.timeout', 60))
                ->post($endpoint, [
                    'html' => $html,
                    'setJavaScriptEnabled' => false,
                    'viewport' => [
                        'width' => $width,
                        'height' => 800,
                        'deviceScaleFactor' => 1,
                    ],
                    'screenshotOptions' => [
                        'type' => 'png',
                        'fullPage' => true,
                    ],
                    'gotoOptions' => [
                        'waitUntil' => 'networkidle0',
                        'timeout' => 30000,
                    ],
                ])
                ->throw();
        } catch (RequestException|ConnectionException $exception) {
            throw new PreviewUnavailable('Cloudflare Browser Run failed to capture the preview: '.$exception->getMessage(), previous: $exception);
        }

        $body = $response->body();

        if (! str_starts_with($body, "\x89PNG")) {
            throw new PreviewUnavailable('Cloudflare Browser Run did not return a PNG.');
        }

        return $body;
    }
}
