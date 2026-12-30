<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Models\LineProduksi;
use App\Support\AuditLogger;
use App\Support\Penempatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LineProduksiController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->input('search', ''));
        $idGedung = $request->input('gedung');

        $lines = LineProduksi::query()
            ->with('gedung')
            ->denganPemakaian()
            ->when($cari !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('kode_line', 'like', "%{$cari}%")
                ->orWhere('nama_line_produksi', 'like', "%{$cari}%")
                ->orWhere('deskripsi', 'like', "%{$cari}%")
                ->orWhereHas('gedung', fn ($g) => $g->where(fn ($gg) => $gg
                    ->where('nama_gedung', 'like', "%{$cari}%")
                    ->orWhere('kode_gedung', 'like', "%{$cari}%")))))
            ->when(is_scalar($idGedung) && $idGedung !== '', fn ($q) => $q->where('id_gedung', $idGedung))
            ->orderBy('kode_line')
            ->paginate(12)
            ->withQueryString();

        return view('master.line.index', [
            'lines' => $lines,
            'semuaGedung' => Gedung::orderBy('nama_gedung')->get(['id_gedung', 'nama_gedung']),
            'orang' => Penempatan::rincianPerLine(),
        ]);
    }

    /** Formulirnya berupa panel di halaman daftar. */
    public function create()
    {
        return redirect()->route('master.line.index', ['tambah' => 1]);
    }

    public function store(Request $request)
    {
        $line = LineProduksi::create($this->validated($request));

        AuditLogger::write('Menambah line produksi', 'line_produksi', $line->id_line_produksi, null, $line->toArray());

        return $this->kembali($request)->with('success', "{$line->nama_line_produksi} ditambahkan.");
    }

    public function update(Request $request, LineProduksi $line)
    {
        $data = $this->validated($request, $line);
        $before = $line->toArray();
        $line->update($data);

        AuditLogger::write('Mengubah line produksi', 'line_produksi', $line->id_line_produksi, $before, $line->fresh()->toArray());

        return $this->kembali($request)->with('success', "{$line->nama_line_produksi} diubah.");
    }

    public function destroy(Request $request, LineProduksi $line)
    {
        $penghalang = LineProduksi::query()->denganPemakaian()->findOrFail($line->id_line_produksi)
            ->penghalangHapus(Penempatan::jumlahPerLine()[$line->id_line_produksi] ?? 0);

        if ($penghalang !== null) {
            return back()->with('error', "{$line->nama_line_produksi} {$penghalang}");
        }

        $before = $line->toArray();
        $line->delete();

        AuditLogger::write('Menghapus line produksi', 'line_produksi', $line->id_line_produksi, $before, null);

        return $this->kembali($request)->with('success', "{$line->nama_line_produksi} dihapus.");
    }

    /** Panel line juga dibuka dari halaman Gedung. */
    private function kembali(Request $request): RedirectResponse
    {
        $dariGedung = $request->input('_dari') === 'gedung' && $request->user()->hasPermission('gedung.read');

        return redirect()->route($dariGedung ? 'master.gedung.index' : 'master.line.index');
    }

    private function validated(Request $request, ?LineProduksi $line = null): array
    {
        $request->merge(['kode_line' => mb_strtoupper(trim((string) $request->input('kode_line')))]);

        return $request->validate([
            'id_gedung' => ['required', 'exists:gedung,id_gedung'],
            'nama_line_produksi' => ['required', 'string', 'max:100'],
            'kode_line' => ['required', 'string', 'max:20', Rule::unique('line_produksi', 'kode_line')->ignore($line)],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ], [
            'id_gedung.*' => 'Pilih gedungnya.',
            'nama_line_produksi.required' => 'Nama line wajib diisi.',
            'nama_line_produksi.max' => 'Nama line paling banyak 100 karakter.',
            'kode_line.required' => 'Kode line wajib diisi.',
            'kode_line.max' => 'Kode line paling banyak 20 karakter.',
            'kode_line.unique' => 'Kode ini sudah dipakai line lain.',
            'deskripsi.max' => 'Keterangan paling banyak 255 karakter.',
        ]);
    }
}
