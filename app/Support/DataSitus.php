<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Tabel milik halaman depan. Selalu di database aplikasi, juga saat pengunjung sedang berada di ruang demo. */
class DataSitus
{
    /** Batas simpan permintaan demo dan masukan. Angka ini tertulis di halaman Kebijakan privasi. */
    public const BULAN_SIMPAN = 12;

    public static function tabel(string $nama): Builder
    {
        return DB::connection(config('situs.koneksi'))->table("situs_{$nama}");
    }

    public static function hapusYangLama(): int
    {
        $batas = now()->subMonths(self::BULAN_SIMPAN);

        return self::tabel('kontak')->where('dikirim_pada', '<', $batas)->delete()
            + self::tabel('masukan')->where('dikirim_pada', '<', $batas)->delete();
    }
}
