<?php

namespace Tapp\FilamentMailBuilder\Rendering;

class VariableInterpolator
{
    public const PATTERN = '/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/';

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
