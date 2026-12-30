<?php

namespace App\Console\Commands;

use App\Services\MasaKerjaService;
use Illuminate\Console\Command;

class NonaktifkanUserKeluar extends Command
{
    protected $signature = 'user:nonaktifkan-keluar';

    protected $description = 'Nonaktifkan user yang tanggal keluarnya sudah tiba.';

    public function handle(MasaKerjaService $masaKerja): int
    {
        $this->info("{$masaKerja->nonaktifkanYangKeluar()} user dinonaktifkan.");

        return self::SUCCESS;
    }
}
