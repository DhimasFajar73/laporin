<?php

namespace App\Support\Demo;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Ruang demo: satu folder per pengunjung, berisi database SQLite dan unggahannya sendiri.
 * Selama ruang dipakai, database, penyimpanan berkas, cache, dan semua kanal notifikasi asli tidak tersentuh.
 */
class Ruang
{
    private const UMUR_DETIK = 7200;

    private const MAKS_UNGGAHAN = 25 * 1024 * 1024;

    public static function nyala(): bool
    {
        return config('situs.demo') && extension_loaded('pdo_sqlite');
    }

    public static function akar(string $isi = ''): string
    {
        return storage_path('app/demo' . ($isi === '' ? '' : "/{$isi}"));
    }

    private static function berkas(string $kode): string
    {
        return self::akar("ruang/{$kode}/data.sqlite");
    }

    public static function ada(?string $kode): bool
    {
        return $kode !== null && Str::isUuid($kode) && is_file(self::berkas($kode));
    }

    /** Kode ruang baru, atau null bila ruangnya sedang penuh. */
    public static function buat(): ?string
    {
        self::bersihkan();
        if (count(glob(self::akar('ruang/*'), GLOB_ONLYDIR)) >= config('situs.maks_ruang')) return null;

        $awal = self::awal();
        $kode = (string) Str::uuid();
        File::ensureDirectoryExists(dirname(self::berkas($kode)));
        copy($awal, self::berkas($kode));

        return $kode;
    }

    /** Mulai dari sini permintaan ini hanya mengenal ruang tersebut. */
    public static function pakai(string $kode): void
    {
        touch(self::berkas($kode)); // Umurnya dihitung dari pemakaian terakhir.
        self::kurung(self::berkas($kode), self::akar("ruang/{$kode}/berkas"));
    }

    public static function penuh(string $kode): bool
    {
        $folder = self::akar("ruang/{$kode}/berkas");
        if (!is_dir($folder)) return false;

        return array_sum(array_map(fn ($f) => $f->getSize(), File::allFiles($folder))) > self::MAKS_UNGGAHAN;
    }

    public static function bersihkan(): void
    {
        foreach (glob(self::akar('ruang/*'), GLOB_ONLYDIR) as $folder) {
            $data = "{$folder}/data.sqlite";
            if ((is_file($data) ? filemtime($data) : filemtime($folder)) < time() - self::UMUR_DETIK) File::deleteDirectory($folder);
        }
        foreach (glob(self::akar('awal-*')) as $lama) {
            if (filemtime($lama) < time() - self::UMUR_DETIK) @unlink($lama);
        }
    }

    private static function kurung(string $database, string $berkas): void
    {
        config([
            'situs.koneksi' => config('situs.koneksi') ?? config('database.default'),
            'database.connections.demo' => ['driver' => 'sqlite', 'database' => $database, 'prefix' => '', 'foreign_key_constraints' => true, 'busy_timeout' => 5000],
            'database.default' => 'demo',
            // Seluruh pengaturannya diganti, supaya demo tetap di disk server walaupun unggahan asli di S3.
            'filesystems.disks.public' => ['driver' => 'local', 'root' => "{$berkas}/public", 'throw' => false],
            'filesystems.disks.local' => ['driver' => 'local', 'root' => "{$berkas}/private", 'throw' => false],
            'cache.default' => 'array',
            'queue.default' => 'sync',
            'mail.default' => 'array',
            'broadcasting.default' => 'null',
            'telegram.enabled' => false,
            'webpush.enabled' => false,
            'services.whatsapp.enabled' => false,
        ]);
        DB::purge('demo');
        Storage::forgetDisk(['public', 'local']);
    }

    /** Salinan awal dibuat ulang tiap jam, supaya shift, tanggal, dan "2 jam yang lalu" selalu cocok. */
    public static function awal(): string
    {
        $jadi = self::akar('awal-' . CarbonImmutable::now()->format('Ymd-H') . '.sqlite');
        if (is_file($jadi)) return $jadi;

        File::ensureDirectoryExists(self::akar('ruang'));
        $kunci = fopen(self::akar('kunci'), 'c');
        flock($kunci, LOCK_EX);
        try {
            if (!is_file($jadi)) self::susun($jadi);
        } finally {
            flock($kunci, LOCK_UN);
            fclose($kunci);
        }

        return $jadi;
    }

    private static function susun(string $jadi): void
    {
        set_time_limit(120);
        $semula = config()->all();
        self::kurung(':memory:', self::akar('awal-berkas'));
        try {
            Artisan::call('migrate', ['--force' => true]);
            DB::transaction(fn () => (new DataDemo)->isi());
            // Disusun di memori lalu ditulis sekali; menulis langsung ke disk jauh lebih lambat.
            @unlink("{$jadi}.baru");
            DB::statement('VACUUM INTO ?', ["{$jadi}.baru"]);
            rename("{$jadi}.baru", $jadi);
        } finally {
            config($semula);
            DB::purge('demo');
            Storage::forgetDisk(['public', 'local']);
        }
    }
}
