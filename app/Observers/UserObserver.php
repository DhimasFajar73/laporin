<?php

namespace App\Observers;

use App\Models\User;
use App\Services\DashboardCacheService;

class UserObserver
{
    public function saved(User $user): void
    {
        app(DashboardCacheService::class)->invalidate();
    }

    public function deleted(User $user): void
    {
        app(DashboardCacheService::class)->invalidate();
    }
}