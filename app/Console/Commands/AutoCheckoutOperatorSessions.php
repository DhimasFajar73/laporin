<?php

namespace App\Console\Commands;

use App\Models\SesiShiftOperator;
use App\Services\OperatorShiftService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoCheckoutOperatorSessions extends Command
{
    protected $signature = 'operator:auto-checkout
                            {--dry-run : Tampilkan jumlah sesi yang akan ditutup tanpa mengubah data}';

    protected $description = 'Check out otomatis sesi operator yang melewati toleransi 30 menit setelah shift selesai.';

    public function handle(OperatorShiftService $service): int
    {
        if ($this->option('dry-run')) {
            $jumlah = SesiShiftOperator::query()
                ->where('status', SesiShiftOperator::STATUS_AKTIF)
                ->where('batas_check_out_at', '<=', now())
                ->count();

            $this->info(
                "{$jumlah} sesi operator akan ditutup otomatis."
            );

            return self::SUCCESS;
        }

        $jumlah = $service->closeExpired();

        if ($jumlah > 0) {
            Log::info(
                'Check out otomatis sesi operator dijalankan.',
                ['jumlah' => $jumlah]
            );
        }

        $this->info(
            "{$jumlah} sesi operator ditutup otomatis."
        );

        return self::SUCCESS;
    }
}
