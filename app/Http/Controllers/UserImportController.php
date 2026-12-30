<?php

namespace App\Http\Controllers;

use App\Imports\UsersImport;
use App\Models\ImportUserTertunda;
use App\Models\PengaturanNik;
use App\Models\Role;
use App\Support\BacaTabel;
use App\Support\BukuExcel;
use App\Support\ImporUser;
use App\Support\NikGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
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
            'hasil' => $request->session()->pull('hasil_import'),
            'atur' => $this->atur(),
        ]);
    }

    /** Pengaturan halaman import untuk resources/js/impor.js. */
    private function atur(): array
    {
        $jenis = ['email' => 'email', 'nomor_telepon' => 'tel'] + array_fill_keys(ImporUser::KOLOM_TANGGAL, 'date');
        $opsi = [
            'role' => Role::query()->orderBy('nama_role')->pluck('nama_role')->all(),
            'status' => ['Aktif', 'Nonaktif'],
            'wajib_ganti_password' => ['Ya', 'Tidak'],
        ];

        return [
            'jenis' => 'user',
            'kolom' => collect(ImporUser::KOLOM)->map(fn ($kolom, $kunci) => array_filter([
                'label' => $kolom[0],
                'ket' => $kolom[1],
                'kenal' => ImporUser::JUDUL_DIKENALI[$kunci] ?? [],
                'jenis' => $jenis[$kunci] ?? null,
                'opsi' => isset($opsi[$kunci]) ? array_map(fn ($nama) => ['nilai' => $nama, 'nama' => $nama], $opsi[$kunci]) : null,
            ], fn ($isi) => $isi !== null))->all(),
            'wajib' => ImporUser::WAJIB,
            'inti' => ImporUser::WAJIB,
            'unik' => 'nik',
            // NIK ini dibuatkan otomatis, jadi boleh sama di banyak baris.
            'bebas' => ['epe', mb_strtolower(trim((string) PengaturanNik::current()->prefix))],
            'kelompok' => 'role',
            'judul' => ['User', 'Role', 'Email', 'Tanggal join'],
            // Password diacak satu per satu, jadi kirimannya kecil supaya tidak kehabisan waktu.
            'perSimpan' => 20,
            'url' => [
                'halaman' => route('master.users.import.create'),
                'daftar' => route('master.users.index'),
                'contoh' => route('master.users.import.contoh'),
                'baca' => route('master.users.import.baca'),
                'periksa' => route('master.users.import.periksa'),
                'simpan' => route('master.users.import.simpan'),
            ],
        ];
    }

    public function contoh()
    {
        $roles = Role::query()->orderBy('nama_role')->pluck('nama_role');
        $judul = array_column(ImporUser::KOLOM, 0);
        $kolom = fn (string $kunci) => Coordinate::stringFromColumnIndex(array_search($kunci, array_keys(ImporUser::KOLOM), true) + 1);

        $buku = new BukuExcel();
        $isian = $buku->lembarIsian('Isi di sini', $judul);
        $buku->pilihan($isian, $kolom('role'), "'Daftar role'!\$A\$2:\$A\$" . ($roles->count() + 1));
        $buku->pilihan($isian, $kolom('wajib_ganti_password'), ['Ya', 'Tidak']);
        $buku->pilihan($isian, $kolom('status'), ['Aktif', 'Nonaktif']);

        $buku->lembar('Daftar role', ['Role'], $roles->map(fn ($role) => [$role]));
        $buku->lembar('Contoh pengisian', $judul, [array_values(array_merge(array_fill_keys(array_keys(ImporUser::KOLOM), ''), [
            'nama_user' => 'Budi Contoh',
            'role' => $roles->first(),
            'email' => 'budi@contoh.test',
            'nomor_telepon' => '081200000000',
            'tanggal_lahir' => '1998-10-11',
            'kota_lahir' => 'Batam',
            'tanggal_join' => '2026-01-05',
            'status' => 'Aktif',
        ]))]);

        return $buku->unduh('contoh-import-user.xlsx');
    }

    public function baca(Request $request)
    {
        return response()->json(['baris' => BacaTabel::dariRequest($request)]);
    }

    public function periksa(Request $request, ImporUser $impor)
    {
        return response()->json(['hasil' => array_map(
            fn ($baris) => $impor->pratinjau($impor->rapikan($baris['data'])),
            $this->kiriman($request, 250)
        )]);
    }

    /**
     * Simpan baris dari halaman import. Yang belum lengkap masuk ke daftar
     * "Perlu dilengkapi" supaya bisa diteruskan kapan saja.
     */
    public function simpan(Request $request, ImporUser $impor)
    {
        $kiriman = $this->kiriman($request, 250);
        $request->validate(['sumber' => ['required', 'string', 'max:180'], 'awal' => ['boolean']]);

        $jumlah = ['baru' => 0, 'diperbarui' => 0];
        $tertunda = 0;

        foreach ($kiriman as $baris) {
            $data = $impor->rapikan($baris['data']);
            // Akun yang ternyata sudah ada (atau hilang) sejak diperiksa tidak langsung ditimpa.
            $sesuai = ($impor->userLama($data) !== null) === (bool) ($baris['lama'] ?? false);

            if (!($baris['tunda'] ?? false) && $sesuai && $impor->periksa($data) === []) {
                try {
                    $jumlah[$impor->simpan($data, $request->user()->id_user) ? 'baru' : 'diperbarui']++;

                    continue;
                } catch (Throwable $e) {
                    Log::error('Gagal menyimpan user dari import.', ['baris' => $baris['no'], 'message' => $e->getMessage()]);
                }
            }

            $tertunda++;
            ImportUserTertunda::updateOrCreate(
                ['created_by' => $request->user()->id_user, 'nama_file' => $request->input('sumber'), 'nomor_baris' => $baris['no']],
                ['data' => $data]
            );
        }

        // Halaman mengirim bertahap; hasilnya dijumlahkan sampai halaman import dibuka lagi.
        $sebelum = $request->boolean('awal') ? [] : $request->session()->get('hasil_import', []);
        $request->session()->put('hasil_import', [
            'baru' => ($sebelum['baru'] ?? 0) + $jumlah['baru'],
            'diperbarui' => ($sebelum['diperbarui'] ?? 0) + $jumlah['diperbarui'],
        ]);

        return response()->json($jumlah + ['tertunda' => $tertunda]);
    }

    /** @return list<array{no: int, data: array<string, ?string>, lama?: bool, tunda?: bool}> */
    private function kiriman(Request $request, int $maksimal): array
    {
        return $request->validate([
            'baris' => ['required', 'array', 'list', "max:{$maksimal}"],
            'baris.*.no' => ['required', 'integer', 'min:1', 'max:100000'],
            'baris.*.lama' => ['nullable', 'boolean'],
            'baris.*.tunda' => ['nullable', 'boolean'],
            'baris.*.data' => ['required', 'array'],
            'baris.*.data.*' => ['nullable', 'string', 'max:500'],
        ])['baris'];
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
            $import->simpan();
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
            $tersimpan += NikGenerator::bergiliran(function () use ($request, $impor, $isian, $id) {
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
