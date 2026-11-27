<?php

namespace App\Observers;

use App\Models\Mesin;
use App\Services\DashboardCacheService;

class MesinObserver
{
    public function saved(Mesin $mesin): void
    {
        app(DashboardCacheService::class)->invalidate();
    }

    public function deleted(Mesin $mesin): void
    {
        app(DashboardCacheService::class)->invalidate();
    }
}