<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Halaman Login
    |--------------------------------------------------------------------------
    |
    | Jika login dibuka dari halaman detail QR, simpan tujuan tersebut
    | agar pengguna dapat kembali ke mesin yang dipindai setelah login.
    |
    */

    public function showLogin(Request $request)
    {
        $redirectPath = $this->validatedQrRedirect(
            $request->query('redirect')
        );

        if ($redirectPath !== null) {
            $request->session()->put(
                'url.intended',
                url($redirectPath)
            );
        }

        return view('auth.login');
    }


    /*
    |--------------------------------------------------------------------------
    | Validasi Tujuan Redirect QR
    |--------------------------------------------------------------------------
    |
    | Hanya menerima path lokal dengan format:
    | /qr/{token}
    |
    | URL eksternal tidak diterima untuk mencegah open redirect.
    |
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

        // Tolak URL eksternal, URL dengan kredensial, atau port eksplisit.
        if (
            isset($parts['scheme']) ||
            isset($parts['host']) ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            isset($parts['port'])
        ) {
            return null;
        }

        // Redirect QR hanya menerima path, tanpa query atau fragment.
        if (
            isset($parts['query']) ||
            isset($parts['fragment'])
        ) {
            return null;
        }

        $path = $parts['path'] ?? '';

        if (
            !is_string($path) ||
            !preg_match(
                '#\A/qr/[A-Za-z0-9-]+\z#D',
                $path
            )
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
                'nik' => [
                    'required',
                    'string',
                    'max:20',
                ],

                'password' => [
                    'required',
                    'string',
                ],

                'remember' => [
                    'nullable',
                    'boolean',
                ],
            ],
            [
                'nik.required' => 'NIK wajib diisi.',
                'nik.max' => 'NIK maksimal 20 karakter.',
                'password.required' => 'Password wajib diisi.',
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | Normalisasi NIK
        |--------------------------------------------------------------------------
        |
        | epe01, Epe01, dan EPE01 dianggap sebagai NIK yang sama.
        |
        */

        $nik = strtoupper(trim($data['nik']));


        /*
        |--------------------------------------------------------------------------
        | Cari User berdasarkan NIK
        |--------------------------------------------------------------------------
        */

        $user = User::query()
            ->whereRaw('UPPER(nik) = ?', [$nik])
            ->first();


        /*
        |--------------------------------------------------------------------------
        | User Tidak Ditemukan
        |--------------------------------------------------------------------------
        */

        if (!$user) {
            return back()
                ->withErrors([
                    'nik' => 'NIK atau password salah.',
                ])
                ->withInput(
                    $request->only('nik')
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Periksa Status Akun
        |--------------------------------------------------------------------------
        */

        if (!$user->status_aktif) {
            return back()
                ->withErrors([
                    'nik' => 'Akun Anda sedang nonaktif. Silakan hubungi Data Entry.',
                ])
                ->withInput(
                    $request->only('nik')
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Periksa Password
        |--------------------------------------------------------------------------
        */

        if (
            empty($user->password) ||
            !Hash::check($data['password'], $user->password)
        ) {
            return back()
                ->withErrors([
                    'nik' => 'NIK atau password salah.',
                ])
                ->withInput(
                    $request->only('nik')
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Login User
        |--------------------------------------------------------------------------
        */

        Auth::login(
            $user,
            $request->boolean('remember')
        );


        /*
        |--------------------------------------------------------------------------
        | Regenerasi Session setelah Login
        |--------------------------------------------------------------------------
        */

        $request->session()->regenerate();


        /*
        |--------------------------------------------------------------------------
        | Wajib Ganti Password
        |--------------------------------------------------------------------------
        |
        | Jangan melewati kewajiban mengganti password.
        | Tujuan QR tetap disimpan di session.
        |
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
        | Redirect ke Halaman Tujuan
        |--------------------------------------------------------------------------
        |
        | Prioritas:
        | 1. Halaman QR yang disimpan saat membuka halaman login.
        | 2. Tujuan sebelumnya yang disimpan middleware autentikasi.
        | 3. Dashboard sebagai tujuan default.
        |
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
