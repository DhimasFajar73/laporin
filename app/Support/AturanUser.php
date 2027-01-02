<?php

namespace App\Support;

use App\Models\Role;
use App\Models\TemporaryUserPassword;
use App\Models\User;
use App\Notifications\PasswordResetRequestNotification;
use App\Services\Notifications\LaporanNotifier;
use App\Services\Notifications\PushDeviceService;
use App\Services\OperatorShiftService;
use Illuminate\Notifications\DatabaseNotification;

/** Batas mengubah akun, berlaku di form ubah user dan di import. */
class AturanUser
{
    public const NONAKTIF_SENDIRI = 'Anda tidak bisa menonaktifkan akun sendiri.';

    /** Alasan role user ini tidak bisa diganti, atau null bila bisa. */
    public static function roleTerkunci(User $user): ?string
    {
        return match (true) {
            self::roleCeo($user->role) => 'Role CEO tidak bisa diubah.',
            self::akunSendiri($user) => 'Anda tidak bisa mengubah role sendiri.',
            default => null,
        };
    }

    public static function roleCeo(?Role $role): bool
    {
        $akses = array_map(fn ($t) => mb_strtolower(trim($t)), explode('|', (string) $role?->hak_akses));

        return in_array('ceo', $akses, true) || str_contains(mb_strtolower((string) $role?->nama_role), 'ceo');
    }

    public static function akunSendiri(User $user): bool
    {
        return $user->exists && $user->getKey() === auth()->id();
    }

    /** Dipanggil setelah password user diganti orang lain: yang lama tidak boleh dibagikan lagi. */
    public static function passwordDireset(User $user): void
    {
        TemporaryUserPassword::where('id_user', $user->id_user)->delete();
        app(PushDeviceService::class)->releaseAll($user);

        // Permintaan lupa password selesai untuk semua Data Entry, agar tidak
        // direset dua kali. Per model supaya cache lonceng ikut dibersihkan.
        DatabaseNotification::query()
            ->where('type', PasswordResetRequestNotification::class)
            ->where('data->reset_user_id', $user->id_user)
            ->whereNull('read_at')
            ->get()
            ->each
            ->markAsRead();
    }

    /**
     * Keluarkan user dari tugas lamanya setelah dinonaktifkan atau berganti jenis role.
     *
     * @return int jumlah penempatan yang ditutup karena ganti role
     */
    public static function lepasTugasLama(User $user, bool $dinonaktifkan, ?string $jenisLama): int
    {
        if ($dinonaktifkan) {
            $user->lepasTugas(now()->toDateString());

            return 0;
        }

        $role = $user->load('role')->role;

        if (!$role?->hasPermission('operator.checkin')) {
            app(OperatorShiftService::class)->tutupSesiBerjalan($user);
        }

        if ($user->wasChanged('id_role') && !$role?->hasPermission('laporan.repair')) {
            app(LaporanNotifier::class)->teknisiBerhenti($user);
        }

        if ($jenisLama === null || $jenisLama === Penempatan::jenis($role)) {
            return 0;
        }

        // Mulai hari ini user sudah bertugas di role barunya.
        return Penempatan::tutupSemua($user, now()->subDay()->toDateString());
    }
}
