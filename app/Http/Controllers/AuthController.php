<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Notifications\PushDeviceService;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Halaman Login
    |--------------------------------------------------------------------------
    */

    public function showLogin(Request $request)
    {
        $lockoutSeconds = $this->getLockoutSeconds($request);

        $redirectPath = $this->validatedQrRedirect(
            $request->query('redirect')
        );

        if ($redirectPath !== null) {
            $request->session()->put(
                'url.intended',
                url($redirectPath)
            );
        }

        return view('auth.login', compact('lockoutSeconds'));
    }

    /*
    |--------------------------------------------------------------------------
    | Mengambil Waktu Lockout
    |--------------------------------------------------------------------------
    */

    private function getLockoutSeconds(Request $request): int
    {
        $nik = strtoupper(trim(
            (string) $request->old(
                'nik',
                $request->query('nik', '')
            )
        ));

        if ($nik === '') {
            return 0;
        }

        $throttleKey = 'login:' . $nik . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return RateLimiter::availableIn($throttleKey);
        }

        return 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Validasi Redirect QR
    |--------------------------------------------------------------------------
    */

    private function validatedQrRedirect(mixed $candidate): ?string
    {
        if (!is_string($candidate)) {
            return null;
        }

        $candidate = trim($candidate);

        if (
            $candidate === '' ||
            str_contains($candidate, '\\')
        ) {
            return null;
        }

        $parts = parse_url($candidate);

        if ($parts === false) {
            return null;
        }

        if (
            isset($parts['scheme']) ||
            isset($parts['host']) ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            isset($parts['port'])
        ) {
            return null;
        }

        if (
            isset($parts['query']) ||
            isset($parts['fragment'])
        ) {
            return null;
        }

        $path = $parts['path'] ?? '';

        if (
            !is_string($path) ||
            !preg_match('#\A/qr/[A-Za-z0-9-]+\z#D', $path)
        ) {
            return null;
        }

        return $path;
    }

    /*
    |--------------------------------------------------------------------------
    | Login
    |--------------------------------------------------------------------------
    */

    public function login(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Validasi Input
        |--------------------------------------------------------------------------
        */

        $data = $request->validate(
            [
                'nik' => ['required', 'string', 'max:20'],
                'password' => ['required', 'string'],
                'remember' => ['nullable', 'boolean'],
            ],
            [
                'nik.required' => 'NIK wajib diisi.',
                'nik.max' => 'NIK maksimal 20 karakter.',
                'password.required' => 'Password wajib diisi.',
            ]
        );

        $nik = strtoupper(trim($data['nik']));

        $throttleKey = 'login:' . $nik . '|' . $request->ip();

        /*
        |--------------------------------------------------------------------------
        | Pemeriksaan Rate Limit
        |--------------------------------------------------------------------------
        */

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {

            $seconds = RateLimiter::availableIn($throttleKey);

            AuditLogger::write(
                'Login diblokir (rate limit)',
                'auth',
                null,
                null,
                [
                    'nik' => $nik,
                    'ip' => $request->ip(),
                ],
                null
            );

            return back()
                ->withErrors([
                    'nik' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
                ])
                ->withInput($request->only('nik'))
                ->with('lockout_seconds', $seconds);
        }

        /*
        |--------------------------------------------------------------------------
        | Mencari User Berdasarkan NIK
        |--------------------------------------------------------------------------
        */

        $user = User::query()
            ->whereRaw('UPPER(nik) = ?', [$nik])
            ->first();

        /*
        |--------------------------------------------------------------------------
        | Pemeriksaan Tanggal Keluar
        |--------------------------------------------------------------------------
        | Jika tanggal keluar sudah tiba atau terlewati,
        | akun otomatis diubah menjadi Nonaktif.
        */

        $expiredOtomatis = false;

        if ($user) {

            $expiredOtomatis = $user->deactivateIfEmploymentExpired();

            if ($expiredOtomatis) {

                AuditLogger::write(
                    'Menonaktifkan user otomatis karena tanggal keluar',
                    'users',
                    $user->id_user,
                    [
                        'status_aktif' => true,
                    ],
                    [
                        'status_aktif' => false,
                        'tanggal_berakhir_join' => $user->tanggal_berakhir_join?->toDateString(),
                        'tanggal_nonaktif' => $user->tanggal_nonaktif?->toDateString(),
                        'alasan_nonaktif' => $user->alasan_nonaktif,
                    ],
                    $user->id_user
                );

                $user->refresh();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Pemeriksaan Kredensial dan Status Akun
        |--------------------------------------------------------------------------
        */

        $akunNonaktif = $user && !$user->isActive();

        if (
            !$user ||
            $akunNonaktif ||
            empty($user->password) ||
            !Hash::check($data['password'], $user->password)
        ) {

            RateLimiter::hit($throttleKey, 60);

            $seconds = RateLimiter::availableIn($throttleKey);

            $isLocked = RateLimiter::tooManyAttempts(
                $throttleKey,
                5
            );

            $alasanGagal = !$user
                ? 'user_tidak_ditemukan'
                : (
                    $akunNonaktif
                        ? (
                            $user->isEmploymentExpired()
                                ? 'masa_kerja_berakhir'
                                : 'akun_nonaktif'
                        )
                        : 'password_salah'
                );

            AuditLogger::write(
                'Login gagal',
                'auth',
                null,
                null,
                [
                    'nik' => $nik,
                    'ip' => $request->ip(),
                    'ua' => $request->userAgent(),
                    'alasan' => $alasanGagal,
                ],
                null
            );

            $pesan = $akunNonaktif
                ? 'Akun Anda sedang nonaktif. Silakan hubungi Data Entry.'
                : 'NIK atau password salah.';

            $response = back()
                ->withErrors([
                    'nik' => $pesan,
                ])
                ->withInput($request->only('nik'));

            if ($isLocked) {
                return $response->with(
                    'lockout_seconds',
                    $seconds
                );
            }

            return $response;
        }

        /*
        |--------------------------------------------------------------------------
        | Pemeriksaan Role User
        |--------------------------------------------------------------------------
        | Cegah login jika user belum memiliki role.
        */

        if (empty($user->id_role)) {

            RateLimiter::hit($throttleKey, 60);

            AuditLogger::write(
                'Login ditolak (belum ada role)',
                'auth',
                $user->id_user,
                null,
                [
                    'nik' => $nik,
                    'ip' => $request->ip(),
                ],
                $user->id_user
            );

            return back()
                ->withErrors([
                    'nik' => 'Akun Anda belum memiliki role. Silakan hubungi Data Entry untuk mengatur role terlebih dahulu.',
                ])
                ->withInput($request->only('nik'));
        }

        /*
        |--------------------------------------------------------------------------
        | Pemeriksaan Role di Database
        |--------------------------------------------------------------------------
        */

        if (!$user->role) {

            RateLimiter::hit($throttleKey, 60);

            AuditLogger::write(
                'Login ditolak (role tidak valid)',
                'auth',
                $user->id_user,
                null,
                [
                    'nik' => $nik,
                    'id_role' => $user->id_role,
                    'ip' => $request->ip(),
                ],
                $user->id_user
            );

            return back()
                ->withErrors([
                    'nik' => 'Role akun Anda tidak valid (mungkin sudah dihapus). Silakan hubungi Data Entry.',
                ])
                ->withInput($request->only('nik'));
        }

        /*
        |--------------------------------------------------------------------------
        | Login Berhasil
        |--------------------------------------------------------------------------
        */

        RateLimiter::clear($throttleKey);

        Auth::login(
            $user,
            $request->boolean('remember')
        );

        $request->session()->regenerate();

        app(PushDeviceService::class)->releaseOthers($request, $user);

        AuditLogger::write(
            'Login berhasil',
            'auth',
            $user->id_user,
            null,
            [
                'ip' => $request->ip(),
                'ua' => $request->userAgent(),
            ],
            $user->id_user
        );

        /*
        |--------------------------------------------------------------------------
        | Wajib Ganti Password
        |--------------------------------------------------------------------------
        */

        if ($user->wajib_ganti_password) {

            return redirect()
                ->route('profile.password')
                ->with(
                    'warning',
                    'Silakan ganti password Anda terlebih dahulu.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Redirect Setelah Login
        |--------------------------------------------------------------------------
        */

        return redirect()->intended(
            route('dashboard')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    public function logout(Request $request)
    {
        $userId = Auth::id();

        AuditLogger::write(
            'Logout',
            'auth',
            $userId,
            null,
            [
                'ip' => $request->ip(),
            ],
            $userId
        );

        app(PushDeviceService::class)->releaseFor($request, $request->user());

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with(
                'success',
                'Anda berhasil logout.'
            );
    }
}
