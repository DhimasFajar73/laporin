<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Models\LineProduksi;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LineProduksiController extends Controller
{
    /**
     * Menampilkan daftar line produksi.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $query = LineProduksi::query()
            ->with('gedung')
            ->withCount('mesins');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode_line', 'like', "%{$search}%")
                    ->orWhere('nama_line_produksi', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhereHas('gedung', function ($gedungQuery) use ($search) {
                        $gedungQuery->where(
                            'nama_gedung',
                            'like',
                            "%{$search}%"
                        )->orWhere(
                            'kode_gedung',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        }

        $lines = $query
            ->orderBy('nama_line_produksi')
            ->paginate(12)
            ->withQueryString();

        return view('master.line.index', compact(
            'lines',
            'search'
        ));
    }

    /**
     * Form tambah line produksi.
     */
    public function create()
    {
        $gedung = Gedung::orderBy(
            'nama_gedung'
        )->get();

        return view(
            'master.line.create',
            compact('gedung')
        );
    }

    /**
     * Menyimpan line produksi baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'id_gedung' => [
                'required',
                'exists:gedung,id_gedung',
            ],

            'kode_line' => [
                'required',
                'string',
                'max:20',
                'unique:line_produksi,kode_line',
            ],

            'nama_line_produksi' => [
                'required',
                'string',
                'max:100',
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $line = LineProduksi::create($data);

        AuditLogger::write(
            'Menambah line produksi',
            'line_produksi',
            $line->id_line_produksi,
            null,
            $line->toArray()
        );

        return redirect()
            ->route('master.line.index')
            ->with(
                'success',
                'Line produksi berhasil ditambahkan.'
            );
    }

    /**
     * Form edit line produksi.
     */
    public function edit(LineProduksi $line)
    {
        $gedung = Gedung::orderBy(
            'nama_gedung'
        )->get();

        return view(
            'master.line.edit',
            compact('line', 'gedung')
        );
    }

    /**
     * Memperbarui line produksi.
     */
    public function update(
        Request $request,
        LineProduksi $line
    ) {
        $data = $request->validate([
            'id_gedung' => [
                'required',
                'exists:gedung,id_gedung',
            ],

            'kode_line' => [
                'required',
                'string',
                'max:20',

                Rule::unique(
                    'line_produksi',
                    'kode_line'
                )->ignore(
                    $line->id_line_produksi,
                    'id_line_produksi'
                ),
            ],

            'nama_line_produksi' => [
                'required',
                'string',
                'max:100',
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $before = $line->toArray();

        $line->update($data);

        AuditLogger::write(
            'Mengubah line produksi',
            'line_produksi',
            $line->id_line_produksi,
            $before,
            $line->fresh()->toArray()
        );

        return redirect()
            ->route('master.line.index')
            ->with(
                'success',
                'Line produksi berhasil diperbarui.'
            );
    }

    /**
     * Menghapus line produksi.
     */
    public function destroy(LineProduksi $line)
    {
        /*
         * Line tidak boleh dihapus jika:
         * - masih memiliki mesin
         * - masih digunakan pada laporan
         */
        if (
            $line->mesins()->exists()
            || $line->laporan()->exists()
        ) {
            return back()->withErrors([
                'line' =>
                    'Line masih digunakan oleh mesin atau laporan.',
            ]);
        }

        $before = $line->toArray();

        $line->delete();

        AuditLogger::write(
            'Menghapus line produksi',
            'line_produksi',
            $line->id_line_produksi,
            $before,
            null
        );

        return redirect()
            ->route('master.line.index')
            ->with(
                'success',
                'Line produksi berhasil dihapus.'
            );
    }
}