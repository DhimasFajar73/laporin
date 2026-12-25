<?php

namespace App\Http\Controllers;

use App\Models\RekapProduksi;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\BacaTabel;
use App\Support\BukuExcel;
use App\Support\Formatter;
use App\Support\ImporRekapProduksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Import hasil produksi harian oleh Leader. Tampilannya dijalankan resources/js/impor.js. */
class RekapProduksiController extends Controller
{
    /** Baris paling banyak dalam satu kiriman; halaman mengirimnya bertahap. */
    private const PER_KIRIM = 250;

    public function create(Request $request)
    {
        $impor = $this->impor($request);
        $mesin = $impor->mesin()->map(fn ($mesin) => [
            'nilai' => $mesin->kode_mesin,
            'nama' => "{$mesin->kode_mesin}, {$mesin->nama_mesin}",
            'grup' => $mesin->line?->nama_line_produksi,
            'kenal' => [$mesin->nama_mesin],
        ])->all();

        return view('leader.produksi.import', [
            'riwayat' => $this->riwayat($request),
            'adaLine' => $request->user()->accessibleLeaderLineIds() !== [],
            'atur' => [
                'jenis' => 'produksi',
                'kolom' => collect(ImporRekapProduksi::KOLOM)->map(fn ($kolom, $kunci) => array_filter([
                    'label' => $kolom[0],
                    'ket' => $kolom[1],
                    'kenal' => $kolom[2],
                    'jenis' => $kunci === 'tanggal' ? 'date' : null,
                    'opsi' => $kunci === 'mesin' ? $mesin : null,
                ], fn ($isi) => $isi !== null))->all(),
                'wajib' => ImporRekapProduksi::WAJIB,
                'inti' => ImporRekapProduksi::WAJIB,
                'unik' => 'mesin',
                'bebas' => [],
                'kelompok' => 'mesin',
                'judul' => ['Mesin', 'Tanggal', 'Produksi', 'Reject'],
                'perSimpan' => 100,
                'url' => [
                    'daftar' => route('leader.produksi.index'),
                    'contoh' => route('leader.produksi.import.contoh'),
                    'baca' => route('leader.produksi.import.baca'),
                    'periksa' => route('leader.produksi.import.periksa'),
                    'simpan' => route('leader.produksi.import.simpan'),
                    'cetak' => null,
                ],
            ],
        ]);
    }

    public function contoh(Request $request)
    {
        $impor = $this->impor($request);
        $mesin = $impor->mesin()->reject->trashed()->values();
        $judul = array_column(ImporRekapProduksi::KOLOM, 0);
        $kode = fn (int $urutan) => $mesin->get($urutan)?->kode_mesin ?? 'MC-00' . ($urutan + 1);

        $buku = new BukuExcel();
        $isian = $buku->lembarIsian('Isi di sini', $judul);

        if ($mesin->isNotEmpty()) {
            $buku->pilihan($isian, 'A', "'Daftar mesin'!\$A\$2:\$A\$" . ($mesin->count() + 1));
        }

        $buku->lembar('Daftar mesin', ['Kode Mesin', 'Nama Mesin', 'Line'], $mesin->map(fn ($satu) => [
            $satu->kode_mesin, $satu->nama_mesin, $satu->line?->nama_line_produksi,
        ]));
        $buku->lembar('Contoh pengisian', $judul, [
            [$kode(0), '2025-03-17', 1200, 14],
            [$kode(1), '2025-03-17', 640, 5, 'Pagi'],
            [$kode(1), '2025-03-17', 610, 9, 'Malam'],
        ]);

        return $buku->unduh('contoh-import-produksi.xlsx');
    }

    public function baca(Request $request)
    {
        return response()->json(['baris' => BacaTabel::dariRequest($request)]);
    }

    public function periksa(Request $request)
    {
        $impor = $this->impor($request);

        return response()->json(['hasil' => $impor->pratinjau(array_map($impor->rapikan(...), $this->baris($request)))]);
    }

    public function simpan(Request $request)
    {
        $impor = $this->impor($request);
        $isi = $request->validate([
            'sumber' => ['required', 'string', 'max:180'],
            'impor' => ['nullable', 'uuid'],
        ]);
        $baris = $this->baris($request);

        // Kiriman berikutnya dari file yang sama masuk ke import yang sama, asalkan memang milik user ini.
        $lanjutan = filled($isi['impor'] ?? null)
            && RekapProduksi::where('kode_impor', $isi['impor'])->where('diimpor_oleh', $request->user()->id_user)->exists();
        $kode = $lanjutan ? $isi['impor'] : (string) Str::uuid();
        $asal = ['kode_impor' => $kode, 'sumber' => $isi['sumber'], 'diimpor_oleh' => $request->user()->id_user];

        $hasil = array_map(fn ($satu) => $impor->simpan($impor->rapikan($satu), $asal), $baris);
        $baru = count(array_filter($hasil, fn ($satu) => ($satu['status'] ?? null) === 'baru'));

        if ($baru > 0) {
            $this->catat('CREATE', "Meng-import {$baru} baris hasil produksi dari {$isi['sumber']}.", $kode, ['jumlah' => $baru]);
        }

        return response()->json([
            'impor' => $kode,
            'hasil' => array_map(fn ($satu) => [
                'status' => $satu['status'] ?? null,
                'galat' => (object) ($satu['galat'] ?? []),
            ], $hasil),
        ]);
    }

    /** Batalkan satu kali import: semua barisnya dihapus. Data operator tidak tersentuh. */
    public function destroy(Request $request, string $kode)
    {
        $sumber = $this->milikLine($request)->where('kode_impor', $kode)->value('sumber');
        abort_if($sumber === null, 404);

        $jumlah = RekapProduksi::where('kode_impor', $kode)->delete();
        $this->catat('DELETE', "Membatalkan import {$jumlah} baris hasil produksi dari {$sumber}.", $kode, ['jumlah' => $jumlah]);

        return redirect()
            ->route('leader.produksi.import.create')
            ->with('success', 'Import dibatalkan. ' . Formatter::angka($jumlah) . ' baris dihapus.');
    }

    private function riwayat(Request $request)
    {
        $riwayat = $this->milikLine($request)
            ->selectRaw('kode_impor, MIN(sumber) AS sumber, MIN(diimpor_oleh) AS diimpor_oleh, MIN(created_at) AS waktu, COUNT(*) AS baris, '
                . 'COUNT(DISTINCT id_mesin) AS mesin, MIN(tanggal) AS dari, MAX(tanggal) AS sampai, '
                . 'SUM(jumlah_produksi) AS produksi, SUM(jumlah_reject) AS reject')
            ->groupBy('kode_impor')
            ->orderByDesc('waktu')
            ->paginate(10)
            ->fragment('riwayat');

        $kode = $riwayat->pluck('kode_impor');
        $dihitung = RekapProduksi::dihitung()->whereIn('kode_impor', $kode)
            ->selectRaw('kode_impor, COUNT(*) AS jumlah')->groupBy('kode_impor')->pluck('jumlah', 'kode_impor');
        $nama = User::withTrashed()->whereIn('id_user', $riwayat->pluck('diimpor_oleh'))->pluck('nama_user', 'id_user');

        return $riwayat->through(function ($satu) use ($dihitung, $nama) {
            $satu->oleh = $nama[$satu->diimpor_oleh] ?? '-';
            $satu->dilewati = $satu->baris - (int) ($dihitung[$satu->kode_impor] ?? 0);

            return $satu;
        });
    }

    private function impor(Request $request): ImporRekapProduksi
    {
        return new ImporRekapProduksi($request->user()->accessibleLeaderLineIds());
    }

    /** Import yang semua barisnya ada di line Leader ini, termasuk yang dibuat Leader sebelumnya. */
    private function milikLine(Request $request): Builder
    {
        return RekapProduksi::query()->whereNotIn('kode_impor', RekapProduksi::query()
            ->select('kode_impor')
            ->whereNotIn('id_line_produksi', $request->user()->accessibleLeaderLineIds()));
    }

    private function catat(string $aksi, string $keterangan, string $kode, array $metadata): void
    {
        AuditLogger::record(
            action: $aksi,
            module: 'DATA_MESIN',
            description: $keterangan,
            subjectType: 'rekap_produksi',
            metadata: ['kode_impor' => $kode, ...$metadata],
        );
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
