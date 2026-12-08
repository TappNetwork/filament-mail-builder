<?php

namespace Tapp\FilamentMailBuilder\Rendering;

/**
 * Browsers ignore tabs, newlines and control characters inside a URL scheme, so "java\tscript:" runs as javascript:.
 * Only these schemes may appear in a URL attribute. Anchors and relative paths have no scheme and always pass.
 *
 * Values are read from the raw HTML and decoded here, because libxml's HTML parser leaves HTML5 entities such as
 * &Tab; and &colon; undecoded and drops some numeric ones, while browsers decode all of them.
 */
final class UrlPolicy
{
    public const SCHEMES = ['https', 'http', 'mailto', 'tel'];

    public const ATTRIBUTE_PATTERN = '/(?<![\w-])((?:href|src|background|action|poster)\s*=\s*)(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/i';

    /**
     * @return list<array{name: string, value: string}> URL attributes with their entity-decoded values
     */
    public static function attributes(string $html): array
    {
        preg_match_all(self::ATTRIBUTE_PATTERN, $html, $matches, PREG_SET_ORDER);

        return array_map(fn (array $match): array => [
            'name' => strtolower(trim(strtok($match[1], '=') ?: '')),
            'value' => self::decode(self::rawValue($match)),
        ], $matches);
    }

    /**
     * @param  array<int, string>  $match  a match of ATTRIBUTE_PATTERN
     */
    public static function rawValue(array $match): string
    {
        return ($match[2] ?? '') ?: ($match[3] ?? '') ?: ($match[4] ?? '');
    }

    public static function decode(string $value): string
    {
        return (string) preg_replace_callback(
            '/&(?:#(x[0-9a-f]+|[0-9]+);?|([a-z][a-z0-9]*);)/i',
            function (array $matches): string {
                if (($matches[2] ?? '') !== '') {
                    $decoded = html_entity_decode($matches[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                    return $decoded === $matches[0] ? '' : $decoded;
                }

                $codePoint = strtolower($matches[1][0]) === 'x' ? hexdec(substr($matches[1], 1)) : (int) $matches[1];

                return $codePoint > 0 && $codePoint <= 0x10FFFF ? (string) mb_chr((int) $codePoint, 'UTF-8') : '';
            },
            $value
        );
    }

    /**
     * The lowercase scheme of a decoded URL value, or null for anchors and relative paths.
     */
    public static function scheme(string $url): ?string
    {
        $compact = (string) preg_replace('/[\x00-\x20\x7f]+/', '', $url);

        return preg_match('/^([a-z][a-z0-9+.\-]*):/i', $compact, $matches) === 1 ? strtolower($matches[1]) : null;
    }

    public static function allows(string $url): bool
    {
        $scheme = self::scheme($url);

        return $scheme === null || in_array($scheme, self::SCHEMES, true);
    }
}
