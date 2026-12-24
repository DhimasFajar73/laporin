<?php

namespace App\Http\Controllers;

use App\Imports\UsersImport;
use App\Models\ImportUserTertunda;
use App\Models\Role;
use App\Support\ImporUser;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class UserImportController extends Controller
{
    /** Baris yang tampil sekaligus; sisanya muncul setelah yang ini selesai. */
    private const PER_HALAMAN = 50;

    public function create(Request $request, ImporUser $impor)
    {
        $tertunda = ImportUserTertunda::query()->milik($request->user());
        $jumlahTertunda = $tertunda->count();

        $baris = $tertunda->orderBy('id')->limit(self::PER_HALAMAN)->get()->map(function ($item) use ($impor) {
            $user = $impor->userLama($item->data);

            return [
                'id' => $item->id,
                'asal' => "Baris {$item->nomor_baris} di {$item->nama_file}",
                'data' => $item->data,
                'galat' => $impor->periksa($item->data),
                'role' => $impor->role($item->data['role'])?->nama_role,
                'nikLama' => $user?->nik,
            ];
        });

        return view('master.users.import', [
            'baris' => $baris,
            'jumlahTertunda' => $jumlahTertunda,
            'roles' => Role::query()->orderBy('nama_role')->pluck('nama_role'),
            'hasil' => session('hasil_import'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(
            ['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240']],
            [
                'file.required' => 'Pilih file dulu.',
                'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
                'file.max' => 'Ukuran file maksimal 10 MB.',
            ]
        );

        $file = $request->file('file');
        $import = new UsersImport($request->user(), $file->getClientOriginalName());

        try {
            Excel::import($import, $file);
        } catch (Throwable $e) {
            Log::error('Import users gagal.', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            return back()->withErrors(['file' => 'File tidak bisa dibaca. Pastikan isinya tabel Excel atau CSV, lalu coba lagi.']);
        }

        $berhasil = $import->inserted + $import->updated;

        if ($berhasil + $import->failed === 0) {
            return back()->withErrors(['file' => 'Tidak ada data yang dikenali. Periksa judul kolom di baris pertama.']);
        }

        return redirect()
            ->route('master.users.import.create')
            ->with('hasil_import', ['baru' => $import->inserted, 'diperbarui' => $import->updated])
            ->with(
                $import->failed ? 'warning' : 'success',
                "{$berhasil} user masuk." . ($import->failed ? " {$import->failed} baris perlu dilengkapi." : '')
            );
    }

    /** Simpan baris yang sudah lengkap. Isian baris lain tetap diingat. */
    public function lengkapi(Request $request, ImporUser $impor)
    {
        $request->validate([
            'baris' => ['required', 'array'],
            'baris.*' => ['array'],
            'baris.*.*' => ['nullable', 'string', 'max:500'],
        ]);

        $isian = $request->input('baris');
        $tersimpan = 0;

        foreach (array_keys($isian) as $id) {
            $tersimpan += DB::transaction(function () use ($request, $impor, $isian, $id) {
                $item = ImportUserTertunda::query()->milik($request->user())->lockForUpdate()->find($id);

                if (!$item) {
                    return 0;
                }

                $data = $impor->rapikan(array_merge($item->data, Arr::only($isian[$id], array_keys(ImporUser::KOLOM))));

                if ($impor->periksa($data) !== []) {
                    $item->update(['data' => $data]);

                    return 0;
                }

                $impor->simpan($data, $request->user()->id_user);
                $item->delete();

                return 1;
            });
        }

        $sisa = ImportUserTertunda::query()->milik($request->user())->count();

        if ($sisa === 0) {
            return redirect()
                ->route('master.users.index')
                ->with('success', "{$tersimpan} user tersimpan. Semua baris dari Excel sudah masuk.");
        }

        return redirect()
            ->route('master.users.import.create')
            ->with($tersimpan ? 'success' : 'warning', "{$tersimpan} user tersimpan. {$sisa} baris masih perlu dilengkapi.");
    }

    public function destroy(Request $request, int $tertunda)
    {
        ImportUserTertunda::query()->milik($request->user())->findOrFail($tertunda)->delete();

        return response()->json(['sisa' => ImportUserTertunda::query()->milik($request->user())->count()]);
    }
}
