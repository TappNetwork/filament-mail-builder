<?php

namespace Tapp\FilamentMailBuilder\Rendering;

/**
 * The approval handle: the same subject and HTML always give the same hash, and any edit changes it.
 */
final class ContentHash
{
    public static function of(string $subject, string $html): string
    {
        return hash('sha256', (string) json_encode([
            'html' => self::normalize($html),
            'subject' => self::normalize($subject),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public static function normalize(string $value): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $value));
    }
}
