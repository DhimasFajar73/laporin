<?php

namespace App\Http\Controllers;

use App\Models\Mesin;
use App\Models\QrScanLog;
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
        QrScanLogService $logService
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
            'lookupMethod' => 'qr',
        ]);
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
