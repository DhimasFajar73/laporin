<?php

namespace App\Helpers;

class AvatarHelper
{
    public static function initials(string $nama): string
    {
        $nama = trim($nama);

        if ($nama === '') {
            return '?';
        }

        $parts = preg_split('/\s+/', $nama);

        if (count($parts) >= 2) {
            return strtoupper(
                mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1)
            );
        }

        return strtoupper(mb_substr($nama, 0, 2));
    }

    public static function color(string $nama): string
    {
        $colors = [
            'bg-blue-500',
            'bg-emerald-500',
            'bg-purple-500',
            'bg-amber-500',
            'bg-rose-500',
            'bg-indigo-500',
            'bg-teal-500',
            'bg-orange-500',
            'bg-pink-500',
            'bg-sky-500',
            'bg-cyan-500',
            'bg-lime-500',
        ];

        $hash = crc32($nama);
        return $colors[$hash % count($colors)];
    }
}