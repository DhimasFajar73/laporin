<?php

namespace App\Http\Controllers;

use App\Models\PengaturanNik;
use App\Support\AuditLogger;
use App\Support\NikGenerator;
use Illuminate\Http\Request;

class PengaturanNikController extends Controller
{
    /**
     * Menampilkan halaman pengaturan NIK.
     */
    public function index()
    {
        $pengaturan = PengaturanNik::current();

        return view(
            'master.pengaturan-nik.index',
            [
                'pengaturan' => $pengaturan,
                'berikutnya' => NikGenerator::berikutnya(3),
            ]
        );
    }

    /**
     * Tiga NIK berikutnya untuk format yang sedang diketik.
     */
    public function pratinjau(Request $request)
    {
        $data = $request->validate([
            'prefix' => ['required', 'string', 'regex:/^[A-Za-z0-9]{1,10}$/'],
            'jumlah_digit' => ['required', 'integer', 'min:1', 'max:19'],
        ]);

        return response()->json(
            NikGenerator::berikutnya(3, $data['prefix'], (int) $data['jumlah_digit'])
        );
    }

    /**
     * Menyimpan pengaturan prefix dan jumlah digit NIK.
     */
    public function update(Request $request)
    {
        // Rapikan input dan seragamkan prefix menjadi huruf kapital.
        $request->merge([
            'prefix' => strtoupper(
                trim((string) $request->input('prefix'))
            ),
        ]);

        $data = $request->validate(
            [
                'prefix' => [
                    'required',
                    'string',
                    'max:10',
                    'regex:/^[A-Z0-9]+$/',
                ],
                'jumlah_digit' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:19',
                ],
            ],
            [
                'prefix.required' => 'Prefix NIK wajib diisi.',
                'prefix.max' => 'Prefix maksimal 10 karakter.',
                'prefix.regex' =>
                    'Prefix hanya boleh berisi huruf A-Z dan angka 0-9.',
                'jumlah_digit.required' =>
                    'Jumlah digit NIK wajib diisi.',
                'jumlah_digit.integer' =>
                    'Jumlah digit NIK harus berupa bilangan bulat.',
                'jumlah_digit.min' =>
                    'Jumlah digit minimal 1.',
                'jumlah_digit.max' =>
                    'Jumlah digit maksimal 19.',
            ]
        );

        /*
         * Kolom users.nik maksimal 20 karakter.
         * Total panjang prefix + jumlah digit tidak boleh melebihi 20.
         */
        $panjangPrefix = strlen($data['prefix']);
        $jumlahDigit = (int) $data['jumlah_digit'];

        if (($panjangPrefix + $jumlahDigit) > 20) {
            return back()
                ->withInput()
                ->withErrors([
                    'jumlah_digit' =>
                        'Jumlah digit terlalu besar. Panjang prefix dan digit NIK tidak boleh melebihi 20 karakter.',
                ]);
        }

        $pengaturan = PengaturanNik::current();

        $nilaiSebelum = [
            'prefix' => $pengaturan->prefix,
            'jumlah_digit' => (int) $pengaturan->jumlah_digit,
        ];

        $pengaturan->prefix = $data['prefix'];
        $pengaturan->jumlah_digit = $jumlahDigit;
        $pengaturan->save();

        $nilaiSesudah = [
            'prefix' => $pengaturan->prefix,
            'jumlah_digit' => (int) $pengaturan->jumlah_digit,
        ];

        // Catat perubahan pengaturan ke audit log.
        AuditLogger::write(
            'Mengubah pengaturan NIK',
            'pengaturan_nik',
            $pengaturan->id,
            $nilaiSebelum,
            $nilaiSesudah
        );

        return redirect()
            ->route('master.pengaturan-nik.index')
            ->with(
                'success',
                'Pengaturan NIK berhasil disimpan. Pengaturan ini berlaku untuk pembuatan NIK otomatis berikutnya.'
            );
    }
}
