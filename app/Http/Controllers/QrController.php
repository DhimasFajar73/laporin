<?php

namespace App\Http\Controllers;

use App\Models\LaporanKerusakan;
use App\Models\Mesin;
use App\Models\QrScanLog;
use App\Models\User;
use App\Services\OperatorShiftService;
use App\Services\QrScanLogService;
use Illuminate\Http\Request;

class QrController extends Controller
{
    /**
     * Menangani QR Code yang dipindai.
     *
     * QR Code berisi URL /qr/{token}. Token hanya berfungsi sebagai
     * identitas mesin; autentikasi dan permission tetap diperiksa
     * pada setiap tindakan.
     */
    public function handle(
        Request $request,
        string $token,
        QrScanLogService $logService,
        OperatorShiftService $shiftService
    ) {
        $mesin = Mesin::with(['line.gedung'])
            ->where('qr_token', $token)
            ->first();

        if (!$mesin) {
            $logService->record(
                $request,
                null,
                QrScanLog::ACTION_QR_SCAN,
                QrScanLog::HASIL_GAGAL,
                $token
            );

            return response()->view(
                'qr.not-found',
                ['token' => $token],
                404
            );
        }

        // Pencarian manual sudah dicatat pada handleManual(); jangan
        // mencatat dua kali untuk satu proses yang sama.
        if ($request->query('src') !== 'manual') {
            $logService->record(
                $request,
                $mesin,
                QrScanLog::ACTION_QR_SCAN,
                QrScanLog::HASIL_BERHASIL,
                $token
            );
        }

        return view('qr.public', [
            'mesin' => $mesin,
            ...$this->aksiUntuk($request->user(), $mesin, $shiftService),
        ]);
    }

    /**
     * Tindakan yang benar-benar bisa dilakukan pengguna pada mesin ini,
     * supaya tombol tidak berujung penolakan di halaman berikutnya.
     */
    private function aksiUntuk(
        ?User $user,
        Mesin $mesin,
        OperatorShiftService $shiftService
    ): array {
        // Tamu ikut mengetahui adanya laporan supaya tidak login sia-sia;
        // view hanya menampilkan status dan waktunya, bukan isi laporan.
        $laporanBerjalan = LaporanKerusakan::query()
            ->where('id_mesin', $mesin->id_mesin)
            ->masihBerjalan()
            ->latest('tanggal_lapor')
            ->first();

        if (!$user) {
            return [
                'laporanBerjalan' => $laporanBerjalan,
                'bolehLapor' => false,
                'jadwalCheckIn' => null,
                'pemegang' => null,
                'memegangMesin' => false,
                'diLuarLine' => false,
            ];
        }

        $hakLapor = $user->hasPermission('laporan.create');
        $hakCheckIn = $user->hasPermission('operator.checkin');
        $diLineSendiri = in_array(
            (int) $mesin->id_line_produksi,
            array_map('intval', $user->accessibleOperatorLineIds()),
            true
        );

        $sesiAktif = $hakCheckIn ? $shiftService->activeSession($user) : null;
        $jadwal = $hakCheckIn && $diLineSendiri && !$sesiAktif
            ? $this->jadwalCheckInTerbuka($user, $shiftService)
            : null;
        $pemegang = $jadwal
            ? $shiftService->mesinDipakai($user, $jadwal, [$mesin->id_mesin])[$mesin->id_mesin] ?? null
            : null;

        return [
            'laporanBerjalan' => $laporanBerjalan,
            'bolehLapor' => $hakLapor && $diLineSendiri && !$laporanBerjalan,
            'jadwalCheckIn' => $pemegang === null ? $jadwal : null,
            'pemegang' => $pemegang,
            'memegangMesin' => $user->hasPermission('operator.machine_data')
                && (int) $sesiAktif?->id_mesin === (int) $mesin->id_mesin,
            'diLuarLine' => ($hakLapor || $hakCheckIn) && !$diLineSendiri,
        ];
    }

    /** Jadwal yang check in-nya terbuka dan belum pernah dipakai pengguna. */
    private function jadwalCheckInTerbuka(User $user, OperatorShiftService $shiftService): ?array
    {
        $jadwal = $shiftService->checkInSchedule($user);

        return $jadwal !== null && $shiftService->sessionForSchedule($user, $jadwal) === null
            ? $jadwal
            : null;
    }

    /**
     * Menangani pencarian mesin melalui kode manual.
     *
     * Route: POST /qr-manual
     */
    public function handleManual(
        Request $request,
        QrScanLogService $logService
    ) {
        $data = $request->validate(
            [
                'kode_mesin' => [
                    'required',
                    'string',
                    'max:30',
                ],
                'context' => [
                    'nullable',
                    'string',
                    'in:checkin',
                ],
            ],
            [
                'kode_mesin.required' => 'Kode mesin wajib diisi.',
                'kode_mesin.max' => 'Kode mesin maksimal 30 karakter.',
            ]
        );

        $kodeMesin = trim($data['kode_mesin']);

        $mesin = Mesin::with(['line.gedung'])
            ->whereRaw(
                'LOWER(kode_mesin) = ?',
                [mb_strtolower($kodeMesin)]
            )
            ->first();

        if (!$mesin) {
            $logService->record(
                $request,
                null,
                QrScanLog::ACTION_MANUAL_LOOKUP,
                QrScanLog::HASIL_GAGAL,
                $kodeMesin
            );

            return back()
                ->withErrors([
                    'kode_mesin' => 'Mesin dengan kode tersebut tidak ditemukan.',
                ])
                ->withInput();
        }

        $logService->record(
            $request,
            $mesin,
            QrScanLog::ACTION_MANUAL_LOOKUP,
            QrScanLog::HASIL_BERHASIL,
            $mesin->qr_token
        );

        if (($data['context'] ?? null) === 'checkin') {
            return redirect()
                ->route('operator.checkin.index', [
                    'qr_token' => $mesin->qr_token,
                ]);
        }

        // Redirect agar URL halaman informasi tetap /qr/{token} dan
        // refresh tidak mengirim ulang form pencarian.
        return redirect()->route('qr.handle', [
            'token' => $mesin->qr_token,
            'src' => 'manual',
        ]);
    }

    /**
     * Menampilkan halaman scanner kamera.
     */
    public function scanPage(Request $request)
    {
        return view('qr.scan', [
            'context' => $request->query('context') === 'checkin'
                ? 'checkin'
                : null,
        ]);
    }
}
