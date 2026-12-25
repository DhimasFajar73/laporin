<?php

namespace App\Support;

use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Keputusan kecil untuk resources/views/errors. Dipakai saat sesuatu sudah gagal,
 * jadi yang dipakai halaman 419, 429, 500, dan 503 tidak boleh menyentuh database.
 */
class HalamanError
{
    private const PESAN_BAWAAN = [
        '',
        'ANDA TIDAK MEMILIKI HAK AKSES KE HALAMAN INI.',
        'This action is unauthorized.',
        'Not Found',
        'Forbidden',
    ];

    /** Tampil di dalam sidebar dan header, atau berdiri sendiri. Gambar dan berkas yang hilang tidak perlu kerangka penuh. */
    public static function dalam(): bool
    {
        return str_contains((string) request()->header('Accept'), 'text/html')
            && (bool) auth()->user()?->status_aktif;
    }

    /** Pesan khusus dari abort(). Pesan teknis bawaan framework (nama model, nama rute) tidak ditampilkan. */
    public static function pesan(Throwable $e): ?string
    {
        $pesan = trim($e->getMessage());

        return $e->getPrevious() || in_array($pesan, self::PESAN_BAWAAN, true) || str_starts_with($pesan, 'The route ')
            ? null
            : $pesan;
    }

    /** true bila yang kurang adalah izin role, bukan kepemilikan data. */
    public static function karenaRole(Throwable $e): bool
    {
        return $e->getMessage() === 'ANDA TIDAK MEMILIKI HAK AKSES KE HALAMAN INI.';
    }

    /**
     * Alamat untuk "Coba lagi". Setelah mengirim form kembali ke halaman formnya,
     * supaya isian tidak terkirim dua kali. Alamat dari luar aplikasi diabaikan.
     */
    public static function ulang(): string
    {
        if (request()->isMethod('GET')) {
            return request()->fullUrl();
        }

        $asal = (string) request()->headers->get('referer');

        return str_starts_with($asal, url('/').'/') ? $asal : url('/');
    }

    public static function tunggu(Throwable $e, int $bawaan = 60): int
    {
        $detik = $e instanceof HttpExceptionInterface ? ($e->getHeaders()['Retry-After'] ?? null) : null;

        return is_numeric($detik) ? max(1, (int) $detik) : $bawaan;
    }

    /** @return array{0: string, 1: string} alamat dan label tombol utama */
    public static function beranda(): array
    {
        return match (true) {
            ! self::dalam() => [route('login'), 'Ke halaman login'],
            auth()->user()->hasPermission('dashboard.view') => [route('dashboard'), 'Ke dashboard'],
            default => [route('profile.edit'), 'Ke profil saya'],
        };
    }
}
