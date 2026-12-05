<?php

namespace Tapp\FilamentMailBuilder\Rendering;

class VariableInterpolator
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     */
    public function interpolate(string $content, array $data, array $defaults = [], bool $escape = true): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/',
            function (array $matches) use ($data, $defaults, $escape): string {
                $name = $matches[1];
                $value = $data[$name] ?? $defaults[$name] ?? '';

                if (is_bool($value)) {
                    $value = $value ? '1' : '0';
                } elseif (is_scalar($value) || $value === null) {
                    $value = (string) ($value ?? '');
                } else {
                    $value = '';
                }

                return $escape ? e($value) : $value;
            },
            $content
        );
    }
}
