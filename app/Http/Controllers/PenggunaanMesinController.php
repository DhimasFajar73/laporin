<?php

namespace App\Http\Controllers;

use App\Models\PenggunaanMesin;
use App\Models\AktivitasPenggunaanMesin;
use App\Models\Mesin;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenggunaanMesinController extends Controller
{
    /**
     * HALAMAN CHECK-IN / CHECK-OUT MESIN UNTUK OPERATOR
     */
    public function halaman()
    {
        // 1. PROTEKSI: Hanya untuk role operator
        if (auth()->user()->role?->hak_akses !== 'operator') {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Operator.');
        }

        $userId = auth()->user()->id_user;

        $penggunaanAktif = PenggunaanMesin::with(['mesin', 'shift'])
            ->where('id_user', $userId)
            ->where('status', 'aktif')
            ->first();

        // 2. DETEKSI SHIFT OTOMATIS BERDASARKAN JAM SEKARANG
        $jamSekarang = now()->format('H:i:s');
        $shiftUser = Shift::where('status_aktif', true)
            ->where(function ($query) use ($jamSekarang) {
                // Shift normal (jam_mulai < jam_selesai)
                $query->where('jam_mulai', '<=', $jamSekarang)
                      ->where('jam_selesai', '>=', $jamSekarang);
            })
            ->orWhere(function ($query) use ($jamSekarang) {
                // Shift malam (jam_mulai > jam_selesai, misal 22:00 - 06:00)
                $query->where('jam_mulai', '>', $jamSekarang)
                      ->where('jam_selesai', '<=', $jamSekarang);
            })
            ->first();

        // Fallback jika tidak ada shift yang cocok, ambil shift pertama
        if (!$shiftUser) {
            $shiftUser = Shift::where('status_aktif', true)->first();
        }

        // 3. FILTER MESIN BERDASARKAN LINE OPERATOR
        $operatorLines = \App\Models\OperatorLine::where('id_user', $userId)
            ->where(function($q) {
                $q->whereNull('tanggal_berakhir')
                  ->orWhere('tanggal_berakhir', '>=', now()->toDateString());
            })
            ->pluck('id_line_produksi');

        // Tarik semua mesin di area operator (tanpa filter kondisi_mesin)
        $daftarMesin = Mesin::whereIn('id_line_produksi', $operatorLines)
            ->orderBy('kondisi_mesin', 'asc') // Biar yang 'baik' muncul paling atas
            ->orderBy('id_mesin')
            ->get();

        // Jika operator belum punya line, tampilkan semua mesin
        if ($daftarMesin->isEmpty()) {
            $daftarMesin = Mesin::orderBy('kondisi_mesin', 'asc')->orderBy('id_mesin')->get();
        }

        $daftarShift = Shift::where('status_aktif', true)->orderBy('id_shift')->get();

        $riwayat = PenggunaanMesin::with(['mesin', 'shift'])
            ->where('id_user', $userId)
            ->where('status', 'selesai')
            ->orderByDesc('waktu_mulai')
            ->limit(10)
            ->get();

        return view('operator.penggunaan-mesin', compact(
            'penggunaanAktif',
            'daftarMesin',
            'daftarShift',
            'shiftUser',
            'riwayat'
        ));
    }


    /**
     * CHECK-IN OPERATOR KE MESIN
     */
    public function checkIn(Request $request)
    {
        // Tambahan proteksi di API
        if (auth()->user()->role?->hak_akses !== 'operator') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'id_mesin' => 'required|exists:mesin,id_mesin',
            'id_shift' => 'required|exists:shifts,id_shift',
            'keterangan' => 'nullable|string|max:2000',
        ]);

        $userId = auth()->user()->id_user;

        $penggunaan = DB::transaction(function () use ($validated, $userId) {

            $mesin = Mesin::where('id_mesin', $validated['id_mesin'])
                ->lockForUpdate()
                ->firstOrFail();

            $penggunaanAktifOperator = PenggunaanMesin::where('id_user', $userId)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();

            if ($penggunaanAktifOperator) {
                throw ValidationException::withMessages([
                    'id_mesin' => 'Anda masih memiliki sesi penggunaan mesin yang aktif. Silakan check-out terlebih dahulu.',
                ]);
            }

            if ($mesin->kondisi_mesin !== 'baik') {
                throw ValidationException::withMessages([
                    'id_mesin' => 'Mesin tidak dapat digunakan karena kondisinya tidak baik.',
                ]);
            }

            $penggunaanAktifMesin = PenggunaanMesin::where('id_mesin', $mesin->id_mesin)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();

            if ($penggunaanAktifMesin) {
                $waktuSekarang = now();
                $penggunaanAktifMesin->update([
                    'waktu_selesai' => $waktuSekarang,
                    'status' => 'selesai',
                ]);

                AktivitasPenggunaanMesin::where('id_penggunaan', $penggunaanAktifMesin->id_penggunaan)
                    ->whereNull('waktu_selesai')
                    ->update([
                        'waktu_selesai' => $waktuSekarang,
                    ]);
            }

            return PenggunaanMesin::create([
                'id_user' => $userId,
                'id_mesin' => $mesin->id_mesin,
                'id_shift' => $validated['id_shift'],
                'waktu_mulai' => now(),
                'status' => 'aktif',
                'keterangan' => $validated['keterangan'] ?? null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Check-in berhasil. Anda sekarang menggunakan mesin.',
            'data' => $penggunaan->load(['user', 'mesin', 'shift']),
        ], 201);
    }


    /**
     * CHECK-OUT OPERATOR DARI MESIN
     */
    public function checkOut($id_penggunaan)
    {
        $userId = auth()->user()->id_user;

        $penggunaan = DB::transaction(function () use ($id_penggunaan, $userId) {
            $penggunaan = PenggunaanMesin::where('id_penggunaan', $id_penggunaan)
                ->where('id_user', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($penggunaan->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'penggunaan' => 'Sesi penggunaan mesin sudah selesai atau tidak aktif.',
                ]);
            }

            $waktuSekarang = now();

            $penggunaan->update([
                'waktu_selesai' => $waktuSekarang,
                'status' => 'selesai',
            ]);

            AktivitasPenggunaanMesin::where('id_penggunaan', $penggunaan->id_penggunaan)
                ->whereNull('waktu_selesai')
                ->update([
                    'waktu_selesai' => $waktuSekarang,
                ]);

            return $penggunaan;
        });

        return response()->json([
            'success' => true,
            'message' => 'Check-out berhasil. Sesi penggunaan mesin telah selesai.',
            'data' => $penggunaan->load(['user', 'mesin', 'shift']),
        ]);
    }


    /**
     * MENAMPILKAN SESI PENGGUNAAN MESIN YANG SEDANG AKTIF
     */
    public function penggunaanAktif()
    {
        $userId = auth()->user()->id_user;

        $penggunaan = PenggunaanMesin::with(['mesin', 'shift', 'produksiPerJam', 'aktivitas'])
            ->where('id_user', $userId)
            ->where('status', 'aktif')
            ->first();

        return response()->json([
            'success' => true,
            'data' => $penggunaan,
        ]);
    }


    /**
     * MENAMPILKAN RIWAYAT PENGGUNAAN MESIN OPERATOR
     */
    public function riwayatPenggunaan()
    {
        $userId = auth()->user()->id_user;

        $riwayat = PenggunaanMesin::with(['mesin', 'shift'])
            ->where('id_user', $userId)
            ->orderByDesc('waktu_mulai')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $riwayat,
        ]);
    }
}