<?php

namespace Tapp\FilamentMailBuilder\Preview;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Short-lived signed links to rendered previews, so a person or a browser-equipped agent sees the exact HTML.
 * Only previews rendered with the key's own sample values are stored. Callers must not pass real data.
 */
class PreviewLinks
{
    public const ROUTE = 'filament-mail-builder.preview';

    public function create(string $html): string
    {
        $id = (string) Str::uuid();
        $expires = now()->addMinutes((int) config('filament-mail-builder.preview.url_ttl_minutes', 30));

        Cache::put($this->cacheKey($id), $html, $expires);

        return URL::temporarySignedRoute(self::ROUTE, $expires, ['preview' => $id]);
    }

    public function find(string $id): ?string
    {
        $html = Cache::get($this->cacheKey($id));

        return is_string($html) ? $html : null;
    }

    protected function cacheKey(string $id): string
    {
        return 'filament-mail-builder:preview:'.$id;
    }
}
