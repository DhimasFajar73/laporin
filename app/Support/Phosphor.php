<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Ikon Phosphor yang disimpan di resources/icons/phosphor.php.
 */
class Phosphor
{
    private static ?array $icons = null;

    public static function body(string $name, string $weight = 'regular'): string
    {
        self::$icons ??= require resource_path('icons/phosphor.php');

        return self::$icons[$name][$weight]
            ?? throw new InvalidArgumentException("Ikon Phosphor tidak tersedia: {$name} ({$weight})");
    }
}
