<?php

namespace App\Support;

class Brand
{
    public static function contrast(string $a, string $b): float
    {
        $luminance = function (string $hex): float {
            $rgb = array_map(fn ($value) => hexdec($value) / 255, str_split(ltrim($hex, '#'), 2));
            $rgb = array_map(fn ($value) => $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4, $rgb);

            return $rgb[0] * 0.2126 + $rgb[1] * 0.7152 + $rgb[2] * 0.0722;
        };
        $values = [$luminance($a), $luminance($b)];

        return (max($values) + 0.05) / (min($values) + 0.05);
    }

    public static function foreground(string $color): string
    {
        return static::contrast($color, '#FFFFFF') >= 4.5 ? '#FFFFFF' : '#000000';
    }
}
