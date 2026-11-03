<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GedungController extends Controller
{
    /**
     * Menampilkan daftar gedung.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $query = Gedung::query()
            ->withCount('lines');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode_gedung', 'like', "%{$search}%")
                    ->orWhere('nama_gedung', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        $gedung = $query
            ->orderBy('nama_gedung')
            ->paginate(12)
            ->withQueryString();

        return view('master.gedung.index', compact(
            'gedung',
            'search'
        ));
    }

    /**
     * Form tambah gedung.
     */
    public function create()
    {
        return view('master.gedung.create');
    }

    /**
     * Menyimpan gedung baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_gedung' => [
                'required',
                'string',
                'max:20',
                'unique:gedung,kode_gedung',
            ],

            'nama_gedung' => [
                'required',
                'string',
                'max:100',
            ],

            'lokasi' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $gedung = Gedung::create($data);

        AuditLogger::write(
            'Menambah gedung',
            'gedung',
            $gedung->id_gedung,
            null,
            $gedung->toArray()
        );

        return redirect()
            ->route('master.gedung.index')
            ->with(
                'success',
                'Gedung berhasil ditambahkan.'
            );
    }

    /**
     * Form edit gedung.
     */
    public function edit(Gedung $gedung)
    {
        return view(
            'master.gedung.edit',
            compact('gedung')
        );
    }

    /**
     * Memperbarui gedung.
     */
    public function update(
        Request $request,
        Gedung $gedung
    ) {
        $data = $request->validate([
            'kode_gedung' => [
                'required',
                'string',
                'max:20',

                Rule::unique(
                    'gedung',
                    'kode_gedung'
                )->ignore(
                    $gedung->id_gedung,
                    'id_gedung'
                ),
            ],

            'nama_gedung' => [
                'required',
                'string',
                'max:100',
            ],

            'lokasi' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $before = $gedung->toArray();

        $gedung->update($data);

        AuditLogger::write(
            'Mengubah gedung',
            'gedung',
            $gedung->id_gedung,
            $before,
            $gedung->fresh()->toArray()
        );

        return redirect()
            ->route('master.gedung.index')
            ->with(
                'success',
                'Gedung berhasil diperbarui.'
            );
    }

    /**
     * Menghapus gedung.
     */
    public function destroy(Gedung $gedung)
    {
        /*
         * Gedung tidak boleh dihapus
         * jika masih memiliki line produksi.
         */
        if ($gedung->lines()->exists()) {
            return back()->withErrors([
                'gedung' =>
                    'Gedung masih memiliki line produksi.',
            ]);
        }

        $before = $gedung->toArray();

        $gedung->delete();

        AuditLogger::write(
            'Menghapus gedung',
            'gedung',
            $gedung->id_gedung,
            $before,
            null
        );

        return redirect()
            ->route('master.gedung.index')
            ->with(
                'success',
                'Gedung berhasil dihapus.'
            );
    }
}