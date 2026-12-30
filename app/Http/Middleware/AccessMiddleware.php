<?php

namespace App\Http\Middleware;

use App\Services\Notifications\PushDeviceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccessMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        /*
        |--------------------------------------------------------------------------
        | 1. Pemeriksaan Tanggal Keluar
        |--------------------------------------------------------------------------
        | Tanggal keluar adalah hari pertama user tidak boleh mengakses sistem.
        */

        $user->deactivateIfEmploymentExpired();

        /*
        |--------------------------------------------------------------------------
        | 2. Blokir User Nonaktif
        |--------------------------------------------------------------------------
        */

        if (!$user->fresh()->status_aktif) {
            app(PushDeviceService::class)->releaseFor($request, $user);

            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda sudah nonaktif. Silakan hubungi Data Entry.',
                ], 403);
            }

            return redirect()
                ->route('login')
                ->withErrors([
                    'nik' => 'Akun Anda sudah nonaktif. Silakan hubungi Data Entry.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Password Sementara Wajib Diganti
        |--------------------------------------------------------------------------
        | Sampai password diganti, hanya halaman ganti password yang terbuka.
        | Logout berada di luar middleware ini sehingga tetap bisa dipakai.
        */

        if (
            $user->wajib_ganti_password &&
            !$request->routeIs('profile.password', 'profile.password.update')
        ) {
            $pesan = 'Silakan ganti password Anda terlebih dahulu.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $pesan,
                ], 403);
            }

            return redirect()
                ->route('profile.password')
                ->with('warning', $pesan);
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Jika Tidak Ada Permission, Lanjutkan
        |--------------------------------------------------------------------------
        | Berguna ketika middleware dipasang pada seluruh route auth.
        */

        if (empty($permissions)) {
            return $next($request);
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Pemeriksaan Permission yang Sudah Ada
        |--------------------------------------------------------------------------
        */

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        abort(403, 'ANDA TIDAK MEMILIKI HAK AKSES KE HALAMAN INI.');
    }
}