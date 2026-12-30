<?php

namespace App\Support;

use App\Models\PengaturanNik;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class NikGenerator
{
    /**
     * Jalankan penyimpanan user baru bergiliran supaya dua orang yang menambah
     * user bersamaan tidak mendapat NIK yang sama.
     *
     * Kuncinya harus menjadi query pertama di transaksi: bila ada SELECT biasa
     * lebih dulu, MySQL membaca data lama walaupun gilirannya sudah tiba.
     */
    public static function bergiliran(Closure $simpan): mixed
    {
        return DB::transaction(function () use ($simpan) {
            PengaturanNik::query()->lockForUpdate()->find(1);

            return $simpan();
        });
    }

    /**
     * Membuat NIK otomatis berdasarkan pengaturan perusahaan.
     *
     * Contoh:
     * Prefix EPE, 2 digit => EPE01, EPE02, EPE03.
     * Prefix KRY, 3 digit => KRY001, KRY002, KRY003.
     *
     * Parameter prefix dan jumlahDigit bersifat opsional.
     * Jika tidak diisi, sistem menggunakan pengaturan database.
     */
    public static function next(
        ?string $prefix = null,
        ?int $jumlahDigit = null
    ): string {
        return self::berikutnya(1, $prefix, $jumlahDigit)[0];
    }

    /** Beberapa NIK berikutnya secara berurutan, untuk pratinjau. */
    public static function berikutnya(
        int $jumlah,
        ?string $prefix = null,
        ?int $jumlahDigit = null
    ): array {
        /*
        |--------------------------------------------------------------------------
        | AMBIL PENGATURAN PERUSAHAAN
        |--------------------------------------------------------------------------
        */

        $pengaturan = PengaturanNik::current();

        $prefix = strtoupper(
            trim($prefix ?? $pengaturan->prefix)
        );

        $jumlahDigit = $jumlahDigit
            ?? (int) $pengaturan->jumlah_digit;


        /*
        |--------------------------------------------------------------------------
        | VALIDASI PREFIX
        |--------------------------------------------------------------------------
        |
        | Prefix boleh menggunakan huruf dan angka.
        | Panjang maksimum 10 karakter.
        |
        */

        if (
            $prefix === ''
            || !preg_match('/^[A-Z0-9]{1,10}$/', $prefix)
        ) {
            throw new InvalidArgumentException(
                'Prefix NIK harus berisi 1 sampai 10 karakter huruf atau angka.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | VALIDASI JUMLAH DIGIT
        |--------------------------------------------------------------------------
        |
        | Panjang NIK maksimum 20 karakter.
        | Jumlah digit dibatasi agar NIK tidak melebihi batas tersebut.
        |
        */

        $maksimalDigit = 20 - strlen($prefix);

        if ($maksimalDigit < 1) {
            throw new InvalidArgumentException(
                'Prefix NIK terlalu panjang.'
            );
        }

        $jumlahDigit = max(
            1,
            min($jumlahDigit, $maksimalDigit)
        );


        /*
        |--------------------------------------------------------------------------
        | AMBIL NIK DENGAN PREFIX YANG SAMA
        |--------------------------------------------------------------------------
        |
        | User yang sudah di-soft-delete tetap diperhitungkan
        | agar NIK lama tidak digunakan kembali.
        |
        */

        $nikList = User::withTrashed()
            ->whereRaw(
                'UPPER(nik) LIKE ?',
                [$prefix . '%']
            )
            ->pluck('nik');


        /*
        |--------------------------------------------------------------------------
        | CARI NOMOR URUT TERBESAR
        |--------------------------------------------------------------------------
        |
        | Contoh:
        | KRY001
        | KRY002
        | KRY015
        |
        | Nomor terbesar adalah 15.
        |
        */

        $maxNumber = 0;

        $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/i';

        foreach ($nikList as $nik) {
            if (
                preg_match(
                    $pattern,
                    (string) $nik,
                    $matches
                )
            ) {
                $number = (int) $matches[1];

                if ($number > $maxNumber) {
                    $maxNumber = $number;
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | BUAT NIK BERIKUTNYA
        |--------------------------------------------------------------------------
        |
        | str_pad menetapkan jumlah digit minimum.
        | Nomor tidak dipotong jika sudah melebihi jumlah digit.
        |
        */

        $hasil = [];

        while (count($hasil) < $jumlah) {
            $maxNumber++;

            $newNik = strtoupper($prefix . str_pad(
                (string) $maxNumber,
                $jumlahDigit,
                '0',
                STR_PAD_LEFT
            ));

            if (!User::withTrashed()->whereRaw('UPPER(nik) = ?', [$newNik])->exists()) {
                $hasil[] = $newNik;
            }
        }

        return $hasil;
    }
}
