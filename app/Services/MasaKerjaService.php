<?php

namespace App\Services;

use App\Models\User;

class MasaKerjaService
{
    /**
     * Nonaktifkan user yang tanggal keluarnya sudah tiba. Dijalankan scheduler
     * tiap jam, dan juga saat daftar user atau dashboard Data Entry dibuka
     * supaya statusnya benar walau scheduler tidak berjalan.
     */
    public function nonaktifkanYangKeluar(): int
    {
        return User::query()
            ->where('status_aktif', true)
            ->whereDate('tanggal_berakhir_join', '<=', now()->toDateString())
            ->get()
            ->filter(fn (User $user) => $user->deactivateIfEmploymentExpired())
            ->count();
    }
}
