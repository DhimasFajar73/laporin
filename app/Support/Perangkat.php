<?php

namespace App\Support;

/**
 * Nama perangkat yang mudah dikenali dari user agent, misalnya "Chrome di Android".
 */
class Perangkat
{
    /** Urutan penting: Edge dan Opera juga menyebut Chrome, Chrome juga menyebut Safari. */
    private const BROWSER = ['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari'];

    private const SISTEM = ['Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Windows' => 'Windows', 'Macintosh' => 'Mac', 'Linux' => 'Linux'];

    public static function nama(?string $userAgent): string
    {
        $browser = self::cari(self::BROWSER, $userAgent) ?? 'Browser';
        $sistem = self::cari(self::SISTEM, $userAgent);

        return $sistem ? "{$browser} di {$sistem}" : $browser;
    }

    public static function ikon(?string $userAgent): string
    {
        return in_array(self::cari(self::SISTEM, $userAgent), ['Android', 'iPhone', 'iPad'], true) ? 'device-mobile' : 'desktop';
    }

    private static function cari(array $daftar, ?string $userAgent): ?string
    {
        foreach ($daftar as $kata => $nama) {
            if (str_contains((string) $userAgent, $kata)) {
                return $nama;
            }
        }

        return null;
    }
}
