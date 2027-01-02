<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use App\Notifications\AkunCeoNotification;
use App\Services\Notifications\NotificationDeliveryService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Data Entry boleh mengurus akun CEO, tetapi setiap perubahannya dikabarkan
 * ke semua CEO aktif supaya tidak ada yang mengambil alih akses diam-diam.
 */
class KabarCeo
{
    /** Bandingkan user sebelum dan sesudah disimpan. $aktifLama null berarti akun baru. */
    public static function userBerubah(User $user, ?Role $roleLama, ?bool $aktifLama, bool $sandiDiganti = false): void
    {
        if (!AturanUser::roleCeo($user->load('role')->role)) {
            return;
        }

        $siapa = "{$user->nama_user} ({$user->nik})";

        if ($aktifLama === null) {
            self::kirim("membuat akun CEO {$siapa}.", $user);

            return;
        }

        if (!AturanUser::roleCeo($roleLama)) {
            self::kirim("menjadikan {$siapa} CEO.", $user);

            return;
        }

        if ($sandiDiganti) {
            self::kirim("mereset password akun CEO {$siapa}.");
        }

        if ($aktifLama !== (bool) $user->status_aktif) {
            self::kirim(($user->status_aktif ? 'mengaktifkan' : 'menonaktifkan') . " akun CEO {$siapa}.", $user);
        }
    }

    /** @return Collection<int, User> CEO yang sedang aktif, kecuali yang sedang bertindak */
    public static function penerima(): Collection
    {
        return User::with('role')
            ->where('status_aktif', true)
            ->whereIn('id_role', Role::all()->filter(fn (Role $role) => AturanUser::roleCeo($role))->modelKeys())
            ->get()
            ->filter(fn (User $user) => $user->isActive() && !AturanUser::akunSendiri($user));
    }

    /** @param  Collection<int, User>|null  $penerima  diisi bila daftarnya harus diambil sebelum perubahan */
    public static function kirim(string $tindakan, ?User $kecuali = null, ?Collection $penerima = null): void
    {
        $pelaku = auth()->user();

        if (!$pelaku) {
            return;
        }

        $pesan = "{$pelaku->nama_user} ({$pelaku->nik}) {$tindakan} Periksa Audit Log bila Anda tidak mengetahuinya.";

        foreach ($penerima ?? self::penerima() as $ceo) {
            if ($kecuali?->is($ceo)) {
                continue;
            }

            $ceo->notify(new AkunCeoNotification($pesan));

            try {
                app(NotificationDeliveryService::class)->queueTelegramAkun($ceo, $pesan);
            } catch (Throwable $e) {
                // Kabar di aplikasi sudah tersimpan; Telegram tidak boleh menggagalkan perubahannya.
                Log::warning('Gagal menyiapkan kabar akun CEO untuk Telegram.', ['id_user' => $ceo->id_user, 'message' => $e->getMessage()]);
            }
        }
    }
}
