<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequirePassword;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class PasswordConfirmController extends Controller
{
    private const MAKS_PERCOBAAN = 3;

    private const KUNCI_DETIK = 60;

    /** Dipanggil popup konfirmasi password, resources/js/sandi.js. */
    public function confirm(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Isi password Anda.',
        ]);

        $user = $request->user();
        $kunci = 'konfirmasi-password:' . $user->id_user;

        // Dihitung sebelum diperiksa, supaya permintaan bersamaan tidak lolos dari batas.
        $percobaan = RateLimiter::hit($kunci, self::KUNCI_DETIK);

        if ($percobaan > self::MAKS_PERCOBAAN) {
            return $this->gagal($kunci, 0);
        }

        if (!Hash::check($request->input('password'), $user->getAuthPassword())) {
            AuditLogger::write('Konfirmasi password gagal', 'auth', $user->id_user, null, ['ip' => $request->ip()]);

            return $this->gagal($kunci, self::MAKS_PERCOBAAN - $percobaan);
        }

        RateLimiter::clear($kunci);
        session(['auth.password_confirmed_at' => now()->getTimestamp()]);

        AuditLogger::write('Konfirmasi password berhasil', 'auth', $user->id_user, null, ['ip' => $request->ip()]);

        return response()->json(['berlaku' => RequirePassword::BERLAKU]);
    }

    private function gagal(string $kunci, int $sisa): JsonResponse
    {
        $tunggu = $sisa > 0 ? 0 : max(1, RateLimiter::availableIn($kunci));
        $pesan = $tunggu ? 'Terlalu banyak percobaan.' : "Password salah. Sisa {$sisa} percobaan.";

        return response()->json(['message' => $pesan, 'tunggu' => $tunggu], $tunggu ? 429 : 422);
    }
}
