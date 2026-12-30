<?php

namespace App\Http\Controllers;

use App\Models\Mesin;
use App\Models\QrScanLog;
use App\Models\SesiShiftOperator;
use App\Services\OperatorShiftService;
use App\Services\QrScanLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class OperatorCheckInController extends Controller
{
    public function index(
        Request $request,
        OperatorShiftService $service,
        QrScanLogService $logService
    ) {
        $user = $request->user();

        $sesiAktif = $service->activeSession($user);

        $mesinTerpilihId = null;
        $qrTokenTerpilih = null;
        $qrNotice = null;
        $qrToken = $request->query('qr_token');

        if (
            !$sesiAktif
            && is_string($qrToken)
            && trim($qrToken) !== ''
        ) {
            $hasilScan = $this->resolveScannedMachine(
                $request,
                $qrToken,
                $logService
            );

            if ($hasilScan['mesin']) {
                $mesinTerpilihId = $hasilScan['mesin']->id_mesin;
                $qrTokenTerpilih = $hasilScan['mesin']->qr_token;
                $qrNotice = [
                    'type' => 'success',
                    'message' => 'Mesin hasil scan QR berhasil dipilih: '
                        . $hasilScan['mesin']->kode_mesin
                        . ' — '
                        . $hasilScan['mesin']->nama_mesin
                        . '.',
                ];
            } else {
                $qrNotice = [
                    'type' => 'error',
                    'message' => $hasilScan['message'],
                ];
            }
        }

        $jadwalAktif = $sesiAktif
            ? $service->scheduleFromSession($sesiAktif)
            : $service->currentSchedule($user);

        $jadwalCheckIn = $sesiAktif
            ? null
            : $service->checkInSchedule($user);

        // Shift yang sedang dibahas halaman ini. Check in-nya bisa saja sudah
        // ditutup, tetapi sesi yang selesai tetap perlu ditampilkan.
        $jadwalIni = $jadwalCheckIn ?? $jadwalAktif;

        $sesiShiftIni = !$sesiAktif && $jadwalIni
            ? $service->sessionForSchedule($user, $jadwalIni)
            : null;

        $sesiShiftIni?->load([
            'mesin' => fn ($q) => $q->withTrashed(),
            'dataMesin',
        ]);

        $jadwalBerikutnya = $service->upcomingSchedule(
            $user,
            $jadwalIni ? $jadwalIni['batas_check_out_at']->addSecond() : null
        );

        $riwayat = SesiShiftOperator::query()
            ->with([
                'shift',
                // Mesin yang sudah diarsipkan tetap punya riwayat sesi.
                'mesin' => fn ($q) => $q->withTrashed(),
            ])
            ->milik((int) $user->id_user)
            ->where('status', SesiShiftOperator::STATUS_SELESAI)
            ->latest('check_in_at')
            ->paginate(8)
            ->withQueryString();

        $mesinOptions = Mesin::query()
            ->with('line')
            ->whereIn(
                'id_line_produksi',
                $user->accessibleOperatorLineIds()
            )
            ->orderBy('nama_mesin')
            ->get();

        $mesinDipakai = $jadwalCheckIn
            ? $service->mesinDipakai($user, $jadwalCheckIn, $mesinOptions->modelKeys())
            : [];

        return view('operator.check-in.index', compact(
            'sesiAktif',
            'jadwalAktif',
            'jadwalCheckIn',
            'jadwalIni',
            'sesiShiftIni',
            'jadwalBerikutnya',
            'riwayat',
            'mesinOptions',
            'mesinDipakai',
            'mesinTerpilihId',
            'qrTokenTerpilih',
            'qrNotice'
        ));
    }

    /**
     * Resolusi token QR untuk pemilihan mesin pada halaman Check In.
     *
     * Endpoint ini hanya membantu UI memilih mesin. Validasi final tetap
     * dilakukan saat form Check In disubmit.
     */
    public function lookupQr(
        Request $request,
        string $token,
        QrScanLogService $logService
    ) {
        $hasil = $this->resolveScannedMachine(
            $request,
            $token,
            $logService
        );

        if (!$hasil['mesin']) {
            return response()->json([
                'message' => $hasil['message'],
            ], 422);
        }

        $mesin = $hasil['mesin'];

        return response()->json([
            'id_mesin' => $mesin->id_mesin,
            'kode_mesin' => $mesin->kode_mesin,
            'nama_mesin' => $mesin->nama_mesin,
            'line' => $mesin->line?->nama_line_produksi,
        ]);
    }

    public function checkIn(
        Request $request,
        OperatorShiftService $service,
        QrScanLogService $logService
    ) {
        $data = $request->validate([
            'id_mesin' => [
                'required',
                'integer',
                Rule::exists('mesin', 'id_mesin')
                    ->whereNull('deleted_at'),
            ],
            'qr_token' => [
                'nullable',
                'string',
                'max:64',
            ],
        ], [
            'id_mesin.required' => 'Pilih mesin yang menjadi tanggung jawab Anda sebelum check in.',
            'id_mesin.exists' => 'Mesin ini tidak dapat digunakan untuk Check In.',
        ]);

        $qrToken = trim((string) ($data['qr_token'] ?? ''));

        if ($qrToken !== '') {
            $hasilScan = $this->resolveScannedMachine(
                $request,
                $qrToken,
                $logService
            );

            if (!$hasilScan['mesin']) {
                return redirect()
                    ->route('operator.checkin.index')
                    ->withInput()
                    ->withErrors(['id_mesin' => $hasilScan['message']]);
            }

            if ((int) $hasilScan['mesin']->id_mesin !== (int) $data['id_mesin']) {
                return redirect()
                    ->route('operator.checkin.index')
                    ->withInput()
                    ->withErrors([
                        'id_mesin' => 'QR Code tidak valid atau mesin tidak ditemukan.',
                    ]);
            }
        }

        try {
            $sesi = $service->checkIn(
                $request->user(),
                (int) $data['id_mesin']
            );
        } catch (RuntimeException $e) {
            return redirect()
                ->route('operator.checkin.index')
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('operator.machine-data.index')
            ->with(
                'success',
                'Check in berhasil untuk mesin '
                . ($sesi->mesin?->nama_mesin ?? '-')
                . '. Anda dapat mengisi data mesin per jam selama sesi shift aktif.'
            );
    }

    public function checkOut(
        Request $request,
        OperatorShiftService $service
    ) {
        try {
            $service->checkOut($request->user());
        } catch (RuntimeException $e) {
            return redirect()
                ->route('operator.checkin.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('operator.checkin.index')
            ->with(
                'success',
                'Check out berhasil. Akses input data mesin untuk sesi ini sudah ditutup.'
            );
    }

    /**
     * Validasi token QR untuk pemilihan mesin Check In.
     *
     * @return array{mesin: Mesin|null, message: string|null}
     */
    protected function resolveScannedMachine(
        Request $request,
        string $token,
        QrScanLogService $logService
    ): array {
        $token = trim($token);
        $user = $request->user();

        $invalidMessage = 'QR Code tidak valid atau mesin tidak ditemukan.';

        if (
            !preg_match(
                '/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/',
                $token
            )
        ) {
            $logService->record(
                $request,
                null,
                QrScanLog::ACTION_CHECKIN_SCAN,
                QrScanLog::HASIL_GAGAL,
                $token
            );

            return ['mesin' => null, 'message' => $invalidMessage];
        }

        // Mesin yang diarsipkan otomatis tidak ditemukan karena SoftDeletes.
        $mesin = Mesin::with('line')
            ->where('qr_token', $token)
            ->first();

        if (!$mesin) {
            $logService->record(
                $request,
                null,
                QrScanLog::ACTION_CHECKIN_SCAN,
                QrScanLog::HASIL_GAGAL,
                $token
            );

            return ['mesin' => null, 'message' => $invalidMessage];
        }

        $lineIds = array_map(
            'intval',
            $user->accessibleOperatorLineIds()
        );

        if (
            $lineIds === []
            || !in_array((int) $mesin->id_line_produksi, $lineIds, true)
        ) {
            $logService->record(
                $request,
                $mesin,
                QrScanLog::ACTION_CHECKIN_SCAN,
                QrScanLog::HASIL_GAGAL,
                $token
            );

            return [
                'mesin' => null,
                'message' => 'Mesin yang dipindai tidak sesuai dengan line penempatan Anda.',
            ];
        }

        $logService->record(
            $request,
            $mesin,
            QrScanLog::ACTION_CHECKIN_SCAN,
            QrScanLog::HASIL_BERHASIL,
            $token
        );

        $service = app(OperatorShiftService::class);
        $jadwal = $service->checkInSchedule($user);
        $pemegang = $jadwal
            ? $service->mesinDipakai($user, $jadwal, [$mesin->id_mesin])[$mesin->id_mesin] ?? null
            : null;

        if ($pemegang !== null) {
            return ['mesin' => null, 'message' => OperatorShiftService::pesanDipakai($mesin, $pemegang)];
        }

        return ['mesin' => $mesin, 'message' => null];
    }
}
