<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Models\WebPushSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Mengenali browser yang berlangganan Web Push, supaya notifikasi milik satu
 * akun tidak terus muncul di perangkat bersama setelah akun itu keluar.
 */
class PushDeviceService
{
    public const COOKIE = 'laporin_push_device';

    private const COOKIE_MINUTES = 60 * 24 * 400;

    public function remember(string $endpointHash): void
    {
        Cookie::queue(self::COOKIE, $endpointHash, self::COOKIE_MINUTES);
    }

    /**
     * Akun keluar: hentikan push akun ini di browser ini saja.
     */
    public function releaseFor(Request $request, User $user): void
    {
        $this->currentDevice($request)
            ?->where('id_user', $user->id_user)
            ->delete();
    }

    /**
     * Akun masuk: hentikan push akun lain yang tertinggal di browser ini,
     * misalnya karena sesinya habis tanpa logout.
     */
    public function releaseOthers(Request $request, User $user): void
    {
        $this->currentDevice($request)
            ?->where('id_user', '!=', $user->id_user)
            ->delete();
    }

    /** Password diganti orang lain: semua perangkat akun ini ikut keluar. */
    public function releaseAll(User $user): void
    {
        WebPushSubscription::query()->where('id_user', $user->id_user)->delete();
    }

    /** Password diganti sendiri: hanya browser ini yang tetap masuk. */
    public function releaseOtherDevices(Request $request, User $user): void
    {
        WebPushSubscription::query()
            ->where('id_user', $user->id_user)
            ->where('endpoint_hash', '!=', (string) $request->cookie(self::COOKIE))
            ->delete();
    }

    private function currentDevice(Request $request)
    {
        $hash = $request->cookie(self::COOKIE);

        return is_string($hash) && $hash !== ''
            ? WebPushSubscription::query()->where('endpoint_hash', $hash)
            : null;
    }
}
