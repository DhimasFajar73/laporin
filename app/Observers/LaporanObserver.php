<?php

namespace App\Observers;

use App\Models\LaporanKerusakan;
use App\Services\DashboardCacheService;

class LaporanObserver
{
    public function saved(LaporanKerusakan $laporan): void
    {
        app(DashboardCacheService::class)->invalidate();
    }

    public function deleted(LaporanKerusakan $laporan): void
    {
        app(DashboardCacheService::class)->invalidate();
    }
}