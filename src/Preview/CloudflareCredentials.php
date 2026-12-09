<?php

namespace Tapp\FilamentMailBuilder\Preview;

/**
 * Same env names and services.cloudflare fallback as the Filament LMS certificate PDFs, so one token serves both.
 */
final readonly class CloudflareCredentials
{
    public function __construct(
        public string $apiToken,
        public string $accountId,
    ) {}

    public static function fromConfig(): self
    {
        $token = config('filament-mail-builder.preview.cloudflare.api_token') ?? config('services.cloudflare.api_token');
        $accountId = config('filament-mail-builder.preview.cloudflare.account_id') ?? config('services.cloudflare.account_id');

        return new self(
            is_string($token) ? trim($token) : '',
            is_string($accountId) ? trim($accountId) : '',
        );
    }

    public function complete(): bool
    {
        return $this->apiToken !== '' && $this->accountId !== '';
    }
}
