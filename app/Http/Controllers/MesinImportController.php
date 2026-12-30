<?php

namespace App\Http\Controllers;

use App\Support\BacaTabel;
use App\Support\BukuExcel;
use App\Support\ImporMesin;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

/** Import banyak mesin dari file atau hasil tempel. Tampilannya dijalankan resources/js/impor.js. */
class MesinImportController extends Controller
{
    /** Baris paling banyak dalam satu kiriman; halaman mengirimnya bertahap. */
    private const PER_KIRIM = 250;

    public function create(Request $request)
    {
        $lines = $this->impor($request)->lines();
        $opsi = [
            'line' => $lines->map(fn ($line) => [
                'nilai' => $line->kode_line,
                'nama' => $line->nama_line_produksi,
                'grup' => $line->gedung?->nama_gedung,
                'kenal' => ["line {$line->nama_line_produksi}", preg_replace('/^line\s+/i', '', $line->nama_line_produksi)],
            ])->all(),
            'gedung' => $lines->pluck('gedung')->filter()->unique('id_gedung')->values()
                ->map(fn ($gedung) => ['nilai' => $gedung->nama_gedung, 'nama' => $gedung->nama_gedung, 'kenal' => [$gedung->kode_gedung]])->all(),
            'kondisi' => collect(config('laporin.machine_conditions', []))
                ->map(fn ($nama, $kunci) => ['nilai' => $nama, 'nama' => $nama, 'kenal' => [$kunci]])->values()->all(),
        ];

        return view('mesin.import', ['atur' => [
            'jenis' => 'mesin',
            'kolom' => collect(ImporMesin::KOLOM)->map(fn ($kolom, $kunci) => array_filter([
                'label' => $kolom[0],
                'ket' => $kolom[1],
                'kenal' => $kolom[2],
                'jenis' => $kunci === 'tanggal_instalasi' ? 'date' : null,
                'opsi' => $opsi[$kunci] ?? null,
            ], fn ($isi) => $isi !== null))->all(),
            'wajib' => ImporMesin::WAJIB,
            'inti' => ImporMesin::WAJIB,
            'unik' => 'kode_mesin',
            'bebas' => [],
            'kelompok' => 'line',
            'judul' => ['Mesin', 'Line', 'Kondisi', 'Dipasang'],
            'perSimpan' => 100,
            'url' => [
                'daftar' => route('mesin.index'),
                'contoh' => route('mesin.import.contoh'),
                'baca' => route('mesin.import.baca'),
                'periksa' => route('mesin.import.periksa'),
                'simpan' => route('mesin.import.simpan'),
                'cetak' => $request->user()->hasPermission('mesin.read') ? route('mesin.qr.print-all', ['baru' => 1]) : null,
            ],
        ]]);
    }

    public function contoh(Request $request)
    {
        $lines = $this->impor($request)->lines();
        $judul = array_column(ImporMesin::KOLOM, 0);
        $kondisi = array_values(config('laporin.machine_conditions', []));

        $buku = new BukuExcel();
        $isian = $buku->lembarIsian('Isi di sini', $judul);
        $buku->pilihan($isian, 'E', $kondisi);

        if ($lines->isNotEmpty()) {
            $buku->pilihan($isian, 'C', "'Daftar line'!\$A\$2:\$A\$" . ($lines->count() + 1));
        }

        $buku->lembar('Daftar line', ['Kode Line', 'Nama Line', 'Gedung'], $lines->map(fn ($line) => [
            $line->kode_line, $line->nama_line_produksi, $line->gedung?->nama_gedung,
        ]));
        $buku->lembar('Contoh pengisian', $judul, [
            ['ASM-01', 'Mesin Assembly 01', $lines->first()?->kode_line ?? 'LN-1', $lines->first()?->gedung?->nama_gedung, $kondisi[0] ?? 'Baik', '2025-03-17'],
            ['ASM-02', 'Mesin Assembly 02', $lines->last()?->kode_line ?? 'LN-2'],
        ]);

        return $buku->unduh('contoh-import-mesin.xlsx');
    }

    public function baca(Request $request)
    {
        return response()->json(['baris' => BacaTabel::dariRequest($request)]);
    }

    public function periksa(Request $request)
    {
        $impor = $this->impor($request);
        $baris = array_map($impor->rapikan(...), $this->baris($request));
        $lama = $impor->mesinLama(array_column($baris, 'kode_mesin'));

        return response()->json(['hasil' => array_map(
            fn ($data) => $impor->pratinjau($data, $lama->get(mb_strtolower($data['kode_mesin']))),
            $baris
        )]);
    }

    public function simpan(Request $request)
    {
        $request->validate(['awal' => ['boolean'], 'baris.*.lama' => ['boolean']]);

        $impor = $this->impor($request);
        $hasil = [];

        foreach ($this->baris($request) as $satu) {
            try {
                $hasil[] = $impor->simpan($impor->rapikan($satu), (bool) ($satu['lama'] ?? false));
            } catch (UniqueConstraintViolationException) {
                $hasil[] = ['galat' => ['kode_mesin' => 'Kode mesin ini sudah dipakai.']];
            }
        }

        // Diingat untuk tombol "Cetak QR mesin baru"; kiriman pertama memulai daftar baru.
        $baru = collect($hasil)->where('status', 'baru')->pluck('id')->all();
        $request->session()->put('mesin_baru_diimpor', [...($request->boolean('awal') ? [] : session('mesin_baru_diimpor', [])), ...$baru]);

        return response()->json(['hasil' => array_map(fn ($satu) => [
            'status' => $satu['status'] ?? null,
            'galat' => (object) ($satu['galat'] ?? []),
        ], $hasil)]);
    }

    private function impor(Request $request): ImporMesin
    {
        return new ImporMesin($request->user()->hasPermission('mesin.update'));
    }

    private function baris(Request $request): array
    {
        return $request->validate([
            'baris' => ['required', 'array', 'list', 'max:' . self::PER_KIRIM],
            'baris.*' => ['array'],
            'baris.*.*' => ['nullable', 'max:500'],
        ])['baris'];
    }
}
