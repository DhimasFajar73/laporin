<?php

namespace App\Services;

use App\Models\Mesin;
use App\Models\QrScanLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class QrScanLogService
{
    /**
     * Catat aktivitas pemindaian / pencarian mesin.
     *
     * Log tidak boleh menghambat alur utama, sehingga semua kegagalan
     * pencatatan ditangkap dan hanya ditulis ke application log.
     *
     * Deduplikasi mencegah satu pemindaian tercatat berkali-kali karena
     * callback scanner terpanggil lebih dari sekali atau karena halaman
     * di-render ulang.
     */
    public function record(
        Request $request,
        ?Mesin $mesin,
        string $action,
        string $hasil = QrScanLog::HASIL_BERHASIL,
        ?string $token = null,
        int $dedupeSeconds = 10
    ): void {
        try {
            $token = $token ?: $mesin?->qr_token;
            $userId = $request->user()?->id_user;
            $ipAddress = $request->ip();

            $recent = QrScanLog::query()
                ->where('action', $action)
                ->where('hasil', $hasil)
                ->when(
                    $mesin,
                    fn ($query) => $query->where(
                        'id_mesin',
                        $mesin->id_mesin
                    ),
                    fn ($query) => $query->whereNull('id_mesin')
                )
                ->when(
                    $token,
                    fn ($query) => $query->where('qr_token', $token)
                )
                ->when(
                    $userId,
                    fn ($query) => $query->where('id_user', $userId),
                    fn ($query) => $query
                        ->whereNull('id_user')
                        ->where('ip_address', $ipAddress)
                )
                ->where(
                    'scanned_at',
                    '>=',
                    now()->subSeconds($dedupeSeconds)
                )
                ->exists();

            if ($recent) {
                return;
            }

            QrScanLog::create([
                'id_mesin' => $mesin?->id_mesin,
                'qr_token' => $token
                    ? mb_substr($token, 0, 64)
                    : null,
                'id_user' => $userId,
                'action' => mb_substr($action, 0, 50),
                'hasil' => $hasil,
                'ip_address' => $ipAddress,
                'user_agent' => $request->userAgent(),
                'scanned_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal mencatat QR scan log.', [
                'action' => $action,
                'hasil' => $hasil,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
