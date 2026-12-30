<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Support\AuditLogger;
use App\Support\Penempatan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GedungController extends Controller
{
    /** Kartu gedung beserta line di dalamnya. */
    public function index(Request $request)
    {
        $cari = trim((string) $request->input('search', ''));
        $cocok = fn ($query, array $kolom) => $query->where(fn ($q) => collect($kolom)
            ->each(fn ($k) => $q->orWhere($k, 'like', "%{$cari}%")));

        $gedung = Gedung::query()
            ->with(['lines' => fn ($q) => $q->denganPemakaian()->orderBy('kode_line')])
            ->when($cari !== '', fn ($q) => $q->where(fn ($sub) => $cocok($sub, ['kode_gedung', 'nama_gedung', 'lokasi'])
                ->orWhereHas('lines', fn ($line) => $cocok($line, ['kode_line', 'nama_line_produksi']))))
            ->orderBy('nama_gedung')
            ->paginate(12)
            ->withQueryString();

        return view('master.gedung.index', [
            'gedung' => $gedung,
            'semuaGedung' => Gedung::orderBy('nama_gedung')->get(['id_gedung', 'nama_gedung']),
            'orang' => Penempatan::rincianPerLine(),
        ]);
    }

    /** Formulirnya berupa panel di halaman daftar. */
    public function create()
    {
        return redirect()->route('master.gedung.index', ['tambah' => 1]);
    }

    public function store(Request $request)
    {
        $gedung = Gedung::create($this->validated($request));

        AuditLogger::write('Menambah gedung', 'gedung', $gedung->id_gedung, null, $gedung->toArray());

        return redirect()
            ->route('master.gedung.index')
            ->with('success', "{$gedung->nama_gedung} ditambahkan.");
    }

    public function update(Request $request, Gedung $gedung)
    {
        $data = $this->validated($request, $gedung);
        $before = $gedung->toArray();
        $gedung->update($data);

        AuditLogger::write('Mengubah gedung', 'gedung', $gedung->id_gedung, $before, $gedung->fresh()->toArray());

        return redirect()
            ->route('master.gedung.index')
            ->with('success', "{$gedung->nama_gedung} diubah.");
    }

    public function destroy(Gedung $gedung)
    {
        if ($gedung->lines()->exists()) {
            return back()->with('error', "{$gedung->nama_gedung} masih punya line. Pindahkan atau hapus linenya dulu.");
        }

        $before = $gedung->toArray();
        $gedung->delete();

        AuditLogger::write('Menghapus gedung', 'gedung', $gedung->id_gedung, $before, null);

        return redirect()
            ->route('master.gedung.index')
            ->with('success', "{$gedung->nama_gedung} dihapus.");
    }

    private function validated(Request $request, ?Gedung $gedung = null): array
    {
        $request->merge(['kode_gedung' => mb_strtoupper(trim((string) $request->input('kode_gedung')))]);

        return $request->validate([
            'nama_gedung' => ['required', 'string', 'max:100'],
            'kode_gedung' => ['required', 'string', 'max:20', Rule::unique('gedung', 'kode_gedung')->ignore($gedung)],
            'lokasi' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_gedung.required' => 'Nama gedung wajib diisi.',
            'nama_gedung.max' => 'Nama gedung paling banyak 100 karakter.',
            'kode_gedung.required' => 'Kode gedung wajib diisi.',
            'kode_gedung.max' => 'Kode gedung paling banyak 20 karakter.',
            'kode_gedung.unique' => 'Kode ini sudah dipakai gedung lain.',
            'lokasi.max' => 'Lokasi paling banyak 255 karakter.',
        ]);
    }
}
