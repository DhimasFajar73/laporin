<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\PasswordResetRequestNotification;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Meneruskan permintaan reset password ke Data Entry. Password baru dibuat
 * Data Entry melalui UserController::resetPassword().
 */
class ForgotPasswordController extends Controller
{
    private const MAX_PER_IP = 10;

    private const IP_WINDOW_SECONDS = 600;

    private const ACCOUNT_COOLDOWN_SECONDS = 900;

    public function show()
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['nik' => ['required', 'string', 'max:20']],
            [
                'nik.required' => 'NIK wajib diisi.',
                'nik.max' => 'NIK maksimal 20 karakter.',
            ]
        );

        $ipKey = 'lupa-password:ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($ipKey, self::MAX_PER_IP)) {
            $menit = (int) ceil(RateLimiter::availableIn($ipKey) / 60);

            return back()
                ->withErrors(['nik' => "Terlalu banyak permintaan. Coba lagi dalam {$menit} menit."])
                ->withInput($request->only('nik'));
        }

        RateLimiter::hit($ipKey, self::IP_WINDOW_SECONDS);

        $nik = strtoupper(trim($data['nik']));
        $user = User::query()->whereRaw('UPPER(nik) = ?', [$nik])->first();

        if ($user?->isActive()) {
            $this->notifyDataEntry($user);
        }

        // Pesan sama untuk semua NIK agar akun terdaftar tidak bisa ditebak.
        return redirect()->route('password.forgot')->with(
            'success',
            'Jika NIK terdaftar dan aktif, permintaan sudah diteruskan ke Data Entry. '
                . 'Silakan temui Data Entry dengan membawa kartu identitas karyawan untuk menerima password sementara.'
        );
    }

    private function notifyDataEntry(User $user): void
    {
        $accountKey = 'lupa-password:user:' . $user->id_user;

        if (RateLimiter::tooManyAttempts($accountKey, 1)) {
            return;
        }

        $penerima = User::with('role')
            ->where('status_aktif', true)
            ->get()
            ->filter(fn (User $kandidat) => $kandidat->hasPermission('user.update'));

        Notification::send($penerima, new PasswordResetRequestNotification($user));

        RateLimiter::hit($accountKey, self::ACCOUNT_COOLDOWN_SECONDS);

        AuditLogger::record(
            action: 'PASSWORD_RESET_REQUEST',
            module: 'AUTH',
            description: 'Permintaan lupa password untuk ' . $user->nama_user . '.',
            subjectType: 'users',
            subjectId: $user->id_user,
        );
    }
}
