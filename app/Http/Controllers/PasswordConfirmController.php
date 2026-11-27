<?php

namespace App\Http\Controllers;

use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordConfirmController extends Controller
{
    public function show()
    {
        return view('auth.confirm-password');
    }

    public function confirm(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = $request->user();

        if (!Hash::check($request->password, $user->getAuthPassword())) {
            AuditLogger::write(
                'Konfirmasi password gagal',
                'auth',
                $user->id_user,
                null,
                ['ip' => $request->ip()]
            );

            return back()->withErrors([
                'password' => 'Password yang Anda masukkan salah.',
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        AuditLogger::write(
            'Konfirmasi password berhasil',
            'auth',
            $user->id_user,
            null,
            ['ip' => $request->ip()]
        );

        $url = session()->pull('auth.password_confirmed_url');

        return redirect($url ?: route('dashboard'))
            ->with('success', 'Password terkonfirmasi. Silakan lanjutkan.');
    }
}