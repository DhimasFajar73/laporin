<?php

namespace App\Http\Controllers;

use App\Models\Mesin;
use App\Models\QrScanLog;
use Illuminate\Http\Request;

class QrController extends Controller
{
    /**
     * Menangani QR Code yang dipindai.
     *
     * QR Code berisi URL:
     * /qr/{token}
     *
     * Halaman detail mesin ditampilkan terlebih dahulu.
     * Pengguna login maupun guest menggunakan halaman detail
     * yang sama. Tombol aksi akan disesuaikan pada Blade.
     */
    public function handle(Request $request, string $token)
    {
        $mesin = Mesin::with(['line.gedung'])
            ->where('qr_token', $token)
            ->firstOrFail();

        $this->recordScan(
            $request,
            $mesin,
            'qr_scan'
        );

        return view('qr.public', [
            'mesin' => $mesin,
            'lookupMethod' => 'qr',
        ]);
    }

    /**
     * Menangani pencarian mesin melalui kode manual.
     *
     * Route:
     * POST /qr-manual
     *
     * Route ini sudah didefinisikan di web.php
     * dan berada di dalam middleware auth.
     */
    public function handleManual(Request $request)
    {
        $data = $request->validate(
            [
                'kode_mesin' => [
                    'required',
                    'string',
                    'max:30',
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
            return back()
                ->withErrors([
                    'kode_mesin' => 'Mesin dengan kode tersebut tidak ditemukan.',
                ])
                ->withInput();
        }

        $this->recordScan(
            $request,
            $mesin,
            'manual_lookup'
        );

        return view('qr.public', [
            'mesin' => $mesin,
            'lookupMethod' => 'manual',
        ]);
    }

    /**
     * Menampilkan halaman scanner kamera.
     *
     * Halaman ini hanya dapat diakses pengguna yang login
     * karena route /scan berada di dalam middleware auth.
     */
    public function scanPage()
    {
        return view('qr.scan');
    }

    /**
     * Mencatat aktivitas pemindaian atau pencarian mesin.
     *
     * Kolom scanned_at diisi secara eksplisit.
     * Model QrScanLog menggunakan $timestamps = false.
     */
    protected function recordScan(
        Request $request,
        Mesin $mesin,
        string $action
    ): void {
        QrScanLog::create([
            'id_mesin' => $mesin->id_mesin,
            'id_user' => $request->user()?->id_user,
            'action' => $action,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'scanned_at' => now(),
        ]);
    }
}
