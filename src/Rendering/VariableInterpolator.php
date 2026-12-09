<?php

namespace Tapp\FilamentMailBuilder\Rendering;

use Tapp\FilamentMailBuilder\Preview\PreviewVariables;

class VariableInterpolator
{
    public const PATTERN = '/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/';

    public const HIGHLIGHT_ATTRIBUTE = 'data-mail-builder-variable';

    /** Translucent, so it reads on light and dark backgrounds and keeps the surrounding text color. */
    public const HIGHLIGHT_STYLE = 'background-color:rgba(250,204,21,0.35);box-shadow:0 0 0 1px rgba(202,138,4,0.8);border-radius:3px;color:inherit;';

    /**
     * Preview-only rendering. Inside <body>, variables in text nodes are wrapped in a highlight span. Everywhere else
     * (tag attributes, <head>, <style>, comments) they get the plain value, or stay as tags in raw mode.
     *
     * @param  array<string, mixed>  $data
     */
    public function highlight(string $html, array $data, PreviewVariables $mode): string
    {
        $plain = fn (string $content): string => $mode === PreviewVariables::Raw ? $content : $this->interpolate($content, $data);

        if (preg_match('#<body\b[^>]*>#i', $html, $open, PREG_OFFSET_CAPTURE) !== 1) {
            return $plain($html);
        }

        $start = $open[0][1] + strlen($open[0][0]);
        $close = strripos($html, '</body>');
        $end = $close === false || $close < $start ? strlen($html) : $close;

        $parts = preg_split('#(<!--.*?-->|<style\b.*?</style\s*>|<script\b.*?</script\s*>|<textarea\b.*?</textarea\s*>|<title\b.*?</title\s*>|<[^>]*>)#is', substr($html, $start, $end - $start), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $body = '';

        for ($i = 0, $count = count($parts); $i < $count; $i += 2) {
            $body .= $this->wrap($parts[$i], $data, $mode);

            if (isset($parts[$i + 1])) {
                $body .= $plain($parts[$i + 1]);
            }
        }

        return $plain(substr($html, 0, $start)).$body.$plain(substr($html, $end));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function wrap(string $text, array $data, PreviewVariables $mode): string
    {
        return (string) preg_replace_callback(
            self::PATTERN,
            function (array $matches) use ($data, $mode): string {
                $shown = $mode === PreviewVariables::Raw ? e($matches[0]) : $this->interpolate($matches[0], $data);

                return sprintf('<span %s="%s" style="%s">%s</span>', self::HIGHLIGHT_ATTRIBUTE, $matches[1], self::HIGHLIGHT_STYLE, $shown);
            },
            $text
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function interpolate(string $content, array $data, bool $escape = true): string
    {
        return (string) preg_replace_callback(
            self::PATTERN,
            function (array $matches) use ($data, $escape): string {
                $value = $data[$matches[1]] ?? '';

                $value = match (true) {
                    is_bool($value) => $value ? '1' : '0',
                    is_scalar($value) => (string) $value,
                    default => '',
                };

                return $escape ? e($value) : $value;
            },
            $content
        );
    }

    /**
     * @return list<string>
     */
    public function names(string $content): array
    {
        preg_match_all(self::PATTERN, $content, $matches);

        return array_values(array_unique($matches[1]));
    }
}
