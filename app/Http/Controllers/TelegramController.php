<?php

namespace App\Http\Controllers;

use App\Models\TelegramConnection;
use App\Models\TelegramLinkToken;
use App\Services\Notifications\TelegramBotService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TelegramController extends Controller
{
    public function createLink(Request $request, TelegramBotService $telegram)
    {
        $user = $request->user();

        if (!$telegram->isConfigured()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Telegram belum dikonfigurasi oleh admin.'], 422)
                : back()->with('warning', 'Telegram belum dikonfigurasi oleh admin.');
        }

        $token = bin2hex(random_bytes(20));
        $ttl = max(1, min((int) config('telegram.link_ttl_minutes', 10), 60));

        DB::transaction(function () use ($user, $token, $ttl) {
            // Token baru membatalkan tautan lama yang belum dipakai.
            TelegramLinkToken::query()
                ->where('id_user', $user->id_user)
                ->whereNull('used_at')
                ->delete();

            TelegramLinkToken::create([
                'id_user' => $user->id_user,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes($ttl),
            ]);
        });

        $url = $telegram->startDeepLink($token);

        if ($request->expectsJson()) {
            return $url === null
                ? response()->json(['message' => 'Tautan Telegram tidak dapat dibuat.'], 422)
                : response()->json(['url' => $url, 'menit' => $ttl]);
        }

        if ($url === null) {
            return back()->with('warning', 'Tautan Telegram tidak dapat dibuat.');
        }

        return back()
            ->with('telegram_link_url', $url)
            ->with('success', 'Tautan Telegram dibuat. Buka tautan tersebut lalu tekan Start di Telegram (berlaku ' . $ttl . ' menit).');
    }

    /**
     * Ditanya berkala oleh panel di halaman Profil sampai pengguna menekan Start.
     */
    public function status(Request $request)
    {
        return response()->json([
            'terhubung' => $request->user()->telegramConnection()->exists(),
        ]);
    }

    public function disconnect(Request $request)
    {
        $user = $request->user();

        DB::transaction(function () use ($user) {
            TelegramConnection::query()
                ->where('id_user', $user->id_user)
                ->delete();

            TelegramLinkToken::query()
                ->where('id_user', $user->id_user)
                ->whereNull('used_at')
                ->delete();
        });

        return back()->with('success', 'Akun Telegram berhasil diputuskan.');
    }
}
