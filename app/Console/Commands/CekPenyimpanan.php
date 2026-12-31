<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CekPenyimpanan extends Command
{
    protected $signature = 'penyimpanan:cek';

    protected $description = 'Pastikan berkas unggahan bisa ditulis, dibaca, dan dihapus di penyimpanan yang dipakai.';

    public function handle(): int
    {
        $s3 = config('filesystems.disks.local.driver') === 's3';

        if ($s3) {
            foreach (['key' => 'AWS_ACCESS_KEY_ID', 'secret' => 'AWS_SECRET_ACCESS_KEY', 'region' => 'AWS_DEFAULT_REGION', 'bucket' => 'AWS_BUCKET'] as $isi => $nama) {
                if (trim((string) config("filesystems.disks.local.{$isi}")) === '') {
                    $this->error("UNGGAHAN_S3 menyala, tetapi {$nama} kosong.");

                    return self::FAILURE;
                }
            }
        }

        foreach (['local', 'public'] as $nama) {
            $berkas = 'cek-' . Str::uuid() . '.txt';

            try {
                // Dibuat ulang dengan throw supaya alasan gagalnya terlihat.
                $disk = Storage::build(['throw' => true, 'report' => false] + config("filesystems.disks.{$nama}"));
                $disk->put($berkas, 'cek');
                if ($disk->get($berkas) !== 'cek') throw new RuntimeException('Isi berkas berbeda setelah disimpan.');
                $disk->delete($berkas);
            } catch (Throwable $e) {
                $sebab = $e->getPrevious() ?? $e;
                $this->error("Penyimpanan \"{$nama}\" gagal: " . Str::limit(Str::squish($sebab->getMessage()), 400));

                return self::FAILURE;
            }
        }

        $this->info($s3
            ? 'Penyimpanan siap: S3, bucket ' . config('filesystems.disks.local.bucket') . '.'
            : 'Penyimpanan siap: disk server ini. Di hosting yang menghapus berkas setiap deploy, nyalakan UNGGAHAN_S3.');

        return self::SUCCESS;
    }
}
