<?php

namespace App\Http\Controllers;

use App\Models\PenggunaanMesin;
use App\Models\ProduksiPerJam;
use App\Models\RiwayatPerubahanProduksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProduksiPerJamController extends Controller
{
    /**
     * Menyimpan data produksi per jam.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'jam_mulai' => [
                'required',
                'date',
            ],
            'jam_selesai' => [
                'required',
                'date',
                'after:jam_mulai',
            ],
            'jumlah_output' => [
                'required',
                'integer',
                'min:0',
            ],
            'jumlah_reject' => [
                'required',
                'integer',
                'min:0',
            ],
            'keterangan' => [
                'nullable',
                'string',
            ],
        ]);

        $produksi = DB::transaction(function () use ($user, $data) {

            // Cari sesi penggunaan mesin operator yang masih aktif.
            $penggunaan = PenggunaanMesin::where(
                'id_user',
                $user->id_user
            )
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();

            if (!$penggunaan) {
                throw ValidationException::withMessages([
                    'penggunaan' => 'Anda belum melakukan check-in ke mesin.',
                ]);
            }

            // Cegah input produksi dua kali pada jam yang sama.
            $sudahAda = ProduksiPerJam::where(
                'id_penggunaan',
                $penggunaan->id_penggunaan
            )
                ->where('jam_mulai', $data['jam_mulai'])
                ->exists();

            if ($sudahAda) {
                throw ValidationException::withMessages([
                    'jam_mulai' => 'Data produksi pada jam tersebut sudah tersedia.',
                ]);
            }

            return ProduksiPerJam::create([
                'id_penggunaan' => $penggunaan->id_penggunaan,
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'jumlah_output' => $data['jumlah_output'],
                'jumlah_reject' => $data['jumlah_reject'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);
        });

        return back()->with(
            'success',
            'Data produksi berhasil disimpan.'
        );
    }

    /**
     * Mengedit data produksi.
     * Setiap perubahan akan disimpan ke tabel riwayat.
     */
    public function update(Request $request, $id_produksi)
    {
        $user = auth()->user();

        $data = $request->validate([
            'jumlah_output' => [
                'required',
                'integer',
                'min:0',
            ],
            'jumlah_reject' => [
                'required',
                'integer',
                'min:0',
            ],
            'keterangan' => [
                'nullable',
                'string',
            ],
        ]);

        DB::transaction(function () use (
            $user,
            $id_produksi,
            $data
        ) {

            // Cari produksi yang dimiliki oleh operator.
            $produksi = ProduksiPerJam::where(
                'id_produksi',
                $id_produksi
            )
                ->whereHas('penggunaanMesin', function ($query) use ($user) {
                    $query->where('id_user', $user->id_user);
                })
                ->lockForUpdate()
                ->firstOrFail();

            // Ambil data lama sebelum diperbarui.
            $outputLama = $produksi->jumlah_output;
            $rejectLama = $produksi->jumlah_reject;
            $keteranganLama = $produksi->keterangan;

            $keteranganBaru = $data['keterangan'] ?? null;

            // Periksa apakah ada perubahan data.
            $adaPerubahan =
                $outputLama != $data['jumlah_output'] ||
                $rejectLama != $data['jumlah_reject'] ||
                $keteranganLama !== $keteranganBaru;

            // Tidak perlu membuat riwayat jika tidak ada perubahan.
            if (!$adaPerubahan) {
                return;
            }

            // Simpan riwayat sebelum memperbarui data utama.
            RiwayatPerubahanProduksi::create([
                'id_produksi' => $produksi->id_produksi,
                'id_user' => $user->id_user,

                'output_sebelumnya' => $outputLama,
                'reject_sebelumnya' => $rejectLama,
                'keterangan_sebelumnya' => $keteranganLama,

                'output_sesudahnya' => $data['jumlah_output'],
                'reject_sesudahnya' => $data['jumlah_reject'],
                'keterangan_sesudahnya' => $keteranganBaru,

                'waktu_perubahan' => now(),
            ]);

            // Perbarui data produksi utama.
            $produksi->update([
                'jumlah_output' => $data['jumlah_output'],
                'jumlah_reject' => $data['jumlah_reject'],
                'keterangan' => $keteranganBaru,
            ]);
        });

        return back()->with(
            'success',
            'Data produksi berhasil diperbarui.'
        );
    }

    /**
     * Menampilkan riwayat perubahan produksi milik operator.
     */
    public function riwayatProduksi($id_produksi)
    {
        $user = auth()->user();

        // Pastikan data produksi memang milik operator.
        $produksi = ProduksiPerJam::where(
            'id_produksi',
            $id_produksi
        )
            ->whereHas('penggunaanMesin', function ($query) use ($user) {
                $query->where('id_user', $user->id_user);
            })
            ->firstOrFail();

        $riwayat = RiwayatPerubahanProduksi::with('user')
            ->where('id_produksi', $produksi->id_produksi)
            ->orderByDesc('waktu_perubahan')
            ->get();

        return view('operator.produksi.riwayat', compact(
            'produksi',
            'riwayat'
        ));
    }
}
