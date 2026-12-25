<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tindakan berisiko meminta password ulang, untuk berjaga kalau komputer
 * ditinggal dalam keadaan login. Popupnya ada di resources/js/sandi.js.
 */
class RequirePassword
{
    /** Lama konfirmasi berlaku, dalam detik. */
    public const BERLAKU = 900;

    /** Isian yang tidak boleh ikut tersimpan di session. */
    private const RAHASIA = ['password', 'password_confirmation', 'password_baru', 'password_baru_confirmation'];

    public function handle(Request $request, Closure $next): Response
    {
        return self::sisa() > 0 ? $next($request) : self::tolak($request);
    }

    /** Sisa detik sebelum password ditanya lagi; 0 berarti harus konfirmasi. */
    public static function sisa(): int
    {
        $pada = (int) session('auth.password_confirmed_at', 0);

        return min(self::BERLAKU, max(0, self::BERLAKU - (now()->getTimestamp() - $pada)));
    }

    /** Popup sudah meminta password lebih dulu, jadi ini hanya terjadi bila konfirmasinya keburu habis. */
    public static function tolak(Request $request): Response
    {
        $pesan = 'Belum tersimpan. Simpan sekali lagi, lalu isi password Anda.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $pesan], 423);
        }

        return back()
            ->withInput($request->except(self::RAHASIA))
            ->with('error', $pesan)
            ->with('sandi_diminta', true);
    }
}
