<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Models\LineProduksi;
use App\Models\Mesin;
use App\Models\SesiShiftOperator;
use App\Support\AuditLogger;
use App\Support\BukuExcel;
use App\Support\Formatter;
use App\Support\GayaDokumen;
use App\Support\ImporMesin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class MesinController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Daftar Mesin
    |--------------------------------------------------------------------------
    */

    private function applySearchFilter($query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $query->where(function ($q) use ($search) {
            $q->where('kode_mesin', 'like', "%{$search}%")
                ->orWhere('nama_mesin', 'like', "%{$search}%")
                ->orWhereHas('line', function ($lineQuery) use ($search) {
                    $lineQuery->where(
                        'nama_line_produksi',
                        'like',
                        "%{$search}%"
                    );
                });
        });
    }

    private function applyGedungFilter($query, ?int $gedungId): void
    {
        if ($gedungId === null) {
            return;
        }

        $query->whereHas('line', function ($lineQuery) use ($gedungId) {
            $lineQuery->where('id_gedung', $gedungId);
        });
    }

    /**
     * Filter daftar mesin, dipakai juga oleh cetak QR massal agar hasil
     * cetak sama dengan yang tampil di daftar.
     */
    private function filteredMesinQuery(Request $request, bool $denganKondisi = true)
    {
        $search = trim((string) $request->input('search', ''));
        $kondisi = $denganKondisi ? $request->input('kondisi') : null;
        $gedungId = $request->filled('gedung')
            ? (int) $request->input('gedung')
            : null;

        $query = Mesin::with('line.gedung');
        $this->applySearchFilter($query, $search);
        $this->applyGedungFilter($query, $gedungId);

        return $query->when($kondisi !== null && $kondisi !== '', function ($query) use ($kondisi) {
            $query->where('kondisi_mesin', $kondisi);
        });
    }

    public function index(Request $request)
    {
        $mesin = $this->filteredMesinQuery($request)
            ->orderBy('nama_mesin')
            ->paginate(12)
            ->withQueryString();

        $gedungs = Gedung::orderBy('nama_gedung')->get();

        // Jumlah pada tab mengikuti pencarian dan gedung, bukan kondisi terpilih.
        $jumlahKondisi = $this->filteredMesinQuery($request, false)
            ->toBase()
            ->selectRaw('kondisi_mesin, count(*) as jumlah')
            ->groupBy('kondisi_mesin')
            ->pluck('jumlah', 'kondisi_mesin');

        return view('mesin.index', compact('mesin', 'gedungs', 'jumlahKondisi'));
    }

    /** Excel berisi mesin yang tampil di daftar. Kolomnya sama dengan import, jadi bisa diubah lalu di-import lagi. */
    public function export(Request $request)
    {
        $filter = array_filter($request->only(['search', 'kondisi', 'gedung']), 'filled');

        $baris = $this->filteredMesinQuery($request)
            ->orderBy('nama_mesin')
            ->get()
            ->map(fn (Mesin $mesin) => [
                $mesin->kode_mesin,
                $mesin->nama_mesin,
                $mesin->line?->kode_line,
                $mesin->line?->gedung?->nama_gedung,
                config("laporin.machine_conditions.{$mesin->kondisi_mesin}", $mesin->kondisi_mesin),
                $mesin->tanggal_instalasi,
            ]);

        if ($baris->isEmpty()) {
            return redirect()
                ->route('mesin.index', $filter)
                ->with('warning', 'Tidak ada mesin yang cocok untuk diunduh.');
        }

        $buku = new BukuExcel();
        $buku->lembar('Mesin', array_column(ImporMesin::KOLOM, 0), $baris, [
            'judul' => 'Daftar Mesin',
            'keterangan' => trim(Formatter::angka($baris->count()) . ' mesin. ' . $this->keteranganFilter($filter)),
            'warna' => ['Kondisi' => GayaDokumen::kondisiMesin()],
            'teks' => ['Kode Mesin', 'Line'],
        ]);

        AuditLogger::record(
            action: 'EXPORT',
            module: 'MESIN',
            description: 'Mengekspor data mesin ke Excel.',
            subjectType: 'mesin',
            metadata: ['format' => 'xlsx', 'jumlah' => $baris->count(), 'filter' => $filter],
        );

        return $buku->unduh('mesin-' . now()->format('Ymd-His') . '.xlsx');
    }

    private function keteranganFilter(array $filter): string
    {
        $isi = array_filter([
            'Gedung' => isset($filter['gedung']) ? Gedung::find($filter['gedung'])?->nama_gedung : null,
            'Kondisi' => isset($filter['kondisi']) ? config("laporin.machine_conditions.{$filter['kondisi']}") : null,
            'Pencarian' => $filter['search'] ?? null,
        ], 'filled');

        return implode(' ', array_map(fn ($nama, $nilai) => "{$nama}: {$nilai}.", array_keys($isi), $isi));
    }


    /*
    |--------------------------------------------------------------------------
    | Form Tambah Mesin
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $lines = LineProduksi::with('gedung')
            ->orderBy('nama_line_produksi')
            ->get();

        return view('mesin.create', compact('lines'));
    }


    /*
    |--------------------------------------------------------------------------
    | Simpan Mesin Baru
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $request->validate(
            [
                'id_line_produksi' => [
                    'required',
                    'integer',
                    'exists:line_produksi,id_line_produksi',
                ],

                'kode_mesin' => [
                    'required',
                    'string',
                    'max:30',
                    'unique:mesin,kode_mesin',
                ],

                'nama_mesin' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'kondisi_mesin' => [
                    'required',
                    Rule::in(
                        array_keys(
                            config('laporin.machine_conditions', [])
                        )
                    ),
                ],

                'tanggal_instalasi' => [
                    'nullable',
                    'date',
                ],
            ],
            [
                'id_line_produksi.required' =>
                    'Line produksi wajib dipilih.',

                'id_line_produksi.exists' =>
                    'Line produksi tidak ditemukan.',

                'kode_mesin.required' =>
                    'Kode mesin wajib diisi.',

                'kode_mesin.unique' =>
                    'Kode mesin tersebut sudah digunakan.',

                'nama_mesin.required' =>
                    'Nama mesin wajib diisi.',

                'kondisi_mesin.required' =>
                    'Kondisi awal mesin wajib dipilih.',
            ]
        );

        /*
         * Model Mesin membuat qr_token secara otomatis
         * melalui event creating() saat mesin baru disimpan.
         */
        $mesin = Mesin::create($data);

        AuditLogger::write(
            'Menambah mesin',
            'mesin',
            $mesin->id_mesin,
            null,
            $mesin->fresh()->toArray()
        );

        if (auth()->user()->hasPermission('mesin.update')) {
            return redirect()
                ->route('mesin.edit', $mesin)
                ->with(
                    'success',
                    'Mesin berhasil ditambahkan. Token QR sudah disiapkan.'
                );
        }

        return redirect()
            ->route('mesin.index')
            ->with(
                'success',
                'Mesin berhasil ditambahkan.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Form Edit Mesin
    |--------------------------------------------------------------------------
    */

    public function edit(Mesin $mesin)
    {
        $mesin->loadMissing(['line.gedung']);

        $lines = LineProduksi::with('gedung')
            ->orderBy('nama_line_produksi')
            ->get();

        // Sama dengan Riwayat Kerusakan: laporan yang ditolak Leader tidak ikut.
        $kerusakanTerakhir = $mesin->laporan()
            ->where('status_laporan', '!=', 'ditolak_leader')
            ->latest('tanggal_lapor')
            ->take(3)
            ->get();

        return view(
            'mesin.edit',
            compact('mesin', 'lines', 'kerusakanTerakhir')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Perbarui Data Mesin
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Mesin $mesin
    ) {
        $data = $request->validate(
            [
                'id_line_produksi' => [
                    'required',
                    'integer',
                    'exists:line_produksi,id_line_produksi',
                ],

                'kode_mesin' => [
                    'required',
                    'string',
                    'max:30',
                    Rule::unique('mesin', 'kode_mesin')
                        ->ignore($mesin->id_mesin, 'id_mesin'),
                ],

                'nama_mesin' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'kondisi_mesin' => [
                    'required',
                    Rule::in(
                        array_keys(
                            config('laporin.machine_conditions', [])
                        )
                    ),
                ],

                'tanggal_instalasi' => [
                    'nullable',
                    'date',
                ],
            ],
            [
                'id_line_produksi.required' =>
                    'Line produksi wajib dipilih.',

                'id_line_produksi.exists' =>
                    'Line produksi tidak ditemukan.',

                'kode_mesin.required' =>
                    'Kode mesin wajib diisi.',

                'kode_mesin.unique' =>
                    'Kode mesin tersebut sudah digunakan.',

                'nama_mesin.required' =>
                    'Nama mesin wajib diisi.',

                'kondisi_mesin.required' =>
                    'Kondisi mesin wajib dipilih.',
            ]
        );

        $kondisiAwal = $request->input('kondisi_awal');

        /*
         * Kondisi ikut berubah saat laporan disetujui atau selesai, jadi bisa
         * berbeda dari yang tampil ketika form dibuka. Mesin dikunci dulu
         * supaya isian lama tidak menimpa kondisi yang baru.
         *
         * qr_token tidak dimasukkan ke data update.
         * Mengedit data mesin tidak mengganti token QR.
         */
        $before = DB::transaction(function () use ($mesin, $data, $kondisiAwal): array {
            $terkini = Mesin::whereKey($mesin->getKey())->lockForUpdate()->firstOrFail();
            $sebelum = $terkini->toArray();

            if (filled($kondisiAwal) && $kondisiAwal !== $terkini->kondisi_mesin) {
                if ($data['kondisi_mesin'] === $kondisiAwal) {
                    unset($data['kondisi_mesin']);
                } elseif ($data['kondisi_mesin'] !== $terkini->kondisi_mesin) {
                    throw ValidationException::withMessages([
                        'kondisi_mesin' => 'Kondisi mesin baru saja berubah menjadi '
                            . config("laporin.machine_conditions.{$terkini->kondisi_mesin}", $terkini->kondisi_mesin)
                            . '. Simpan lagi kalau tetap ingin mengubahnya.',
                    ]);
                }
            }

            $terkini->update($data);

            return $sebelum;
        });

        AuditLogger::write(
            'Mengubah mesin',
            'mesin',
            $mesin->id_mesin,
            $before,
            $mesin->fresh()->toArray()
        );

        return redirect()
            ->route('mesin.edit', $mesin)
            ->with(
                'success',
                'Data mesin berhasil diperbarui.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Arsip Mesin (Soft Delete)
    |--------------------------------------------------------------------------
    |
    | Route:
    | DELETE /mesin/{mesin}
    |
    | Name:
    | mesin.destroy
    |
    | Middleware:
    | auth + access:mesin.delete
    |
    */

    public function destroy(Mesin $mesin)
    {
        /*
         * Simpan data sebelum diarsipkan
         * untuk kebutuhan audit log.
         */
        $before = $mesin->toArray();

        /*
         * Soft delete:
         * Data tidak dihapus permanen dari database.
         * Laravel mengisi kolom deleted_at.
         *
         * Mesin dikunci seperti saat laporan dibuat, supaya laporan baru
         * tidak masuk tepat ketika mesinnya diarsipkan. Check in juga begitu.
         */
        $penghalang = DB::transaction(function () use ($mesin): ?string {
            Mesin::whereKey($mesin->getKey())->lockForUpdate()->firstOrFail();

            if ($mesin->laporan()->masihBerjalan()->exists()) {
                return "{$mesin->nama_mesin} masih punya laporan kerusakan yang belum selesai. Selesaikan laporannya dulu, baru arsipkan mesin.";
            }

            // Tanpa mesinnya, operator yang sedang check in tidak bisa mengisi data lagi.
            $sesi = SesiShiftOperator::query()
                ->aktif()
                ->where('id_mesin', $mesin->getKey())
                ->where('batas_check_out_at', '>', now())
                ->with(['user' => fn ($q) => $q->withTrashed()])
                ->first();

            if ($sesi) {
                return "{$mesin->nama_mesin} sedang dipakai " . ($sesi->user?->nama_user ?? 'operator') . '. Arsipkan setelah operatornya check out.';
            }

            $mesin->delete();

            return null;
        });

        if ($penghalang !== null) {
            return back()->with('error', $penghalang);
        }

        /*
         * Ambil kondisi data setelah diarsipkan.
         */
        $after = $mesin->toArray();

        AuditLogger::write(
            'Mengarsipkan mesin',
            'mesin',
            $mesin->id_mesin,
            $before,
            $after
        );

        return redirect()
            ->route('mesin.index')
            ->with(
                'success',
                'Mesin berhasil dipindahkan ke arsip.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Regenerasi QR Code
    |--------------------------------------------------------------------------
    |
    | Route:
    | POST /mesin/{mesin}/qr/regenerate
    |
    | Middleware:
    | auth + access:mesin.update
    |
    */

    public function regenerateQr(Mesin $mesin)
    {
        $before = [
            'kode_mesin' => $mesin->kode_mesin,
            'qr_token_status' => filled($mesin->qr_token)
                ? 'ada'
                : 'kosong',
        ];

        /*
         * Buat UUID yang belum digunakan mesin lain.
         */
        do {
            $newToken = (string) Str::uuid();
        } while (
            Mesin::where('qr_token', $newToken)->exists()
        );

        /*
         * Simpan token QR baru.
         */
        $mesin->qr_token = $newToken;
        $mesin->save();

        $after = [
            'kode_mesin' => $mesin->kode_mesin,
            'qr_token_status' => 'diperbarui',
        ];

        AuditLogger::write(
            'Regenerasi QR Code mesin',
            'mesin',
            $mesin->id_mesin,
            $before,
            $after
        );

        return redirect()
            ->route('mesin.edit', $mesin)
            ->with(
                'success',
                'QR Code berhasil diperbarui. Cetak QR yang baru dan ganti QR lama pada mesin.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Cetak QR Code
    |--------------------------------------------------------------------------
    |
    | Route:
    | GET /mesin/{mesin}/qr/print
    |
    | Middleware:
    | auth + access:mesin.read
    |
    */

    public function printQr(Mesin $mesin)
    {
        abort_unless(
            filled($mesin->qr_token),
            404,
            'Token QR belum tersedia untuk mesin ini.'
        );

        return view('mesin.qr-print', [
            'daftarMesin' => collect([$mesin->load('line.gedung')]),
            'massal' => false,
            'kembaliUrl' => route('mesin.edit', $mesin),
            'alamatLokal' => $this->alamatQrHanyaLokal(),
        ]);
    }

    /**
     * Cetak QR semua mesin yang cocok dengan filter pada daftar mesin.
     */
    public function printQrMassal(Request $request)
    {
        $filter = array_filter($request->only(['search', 'kondisi', 'gedung']), 'filled');

        $daftarMesin = $this->filteredMesinQuery($request)
            // Dari halaman import: hanya mesin yang baru saja ditambahkan.
            ->when($request->boolean('baru'), fn ($query) => $query->whereKey($request->session()->get('mesin_baru_diimpor', [])))
            ->whereNotNull('qr_token')
            ->orderBy('id_line_produksi')
            ->orderBy('kode_mesin')
            ->get();

        if ($daftarMesin->isEmpty()) {
            return redirect()
                ->route('mesin.index', $filter)
                ->with('warning', 'Tidak ada mesin yang cocok untuk dicetak QR-nya.');
        }

        return view('mesin.qr-print', [
            'daftarMesin' => $daftarMesin,
            'massal' => true,
            'kembaliUrl' => route('mesin.index', $filter),
            'alamatLokal' => $this->alamatQrHanyaLokal(),
        ]);
    }

    private function alamatQrHanyaLokal(): bool
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

        return $host === ''
            || $host === 'localhost'
            || str_starts_with($host, '127.');
    }


    /*
    |--------------------------------------------------------------------------
    | Daftar Mesin yang Diarsipkan
    |--------------------------------------------------------------------------
    |
    | Route:
    | GET /mesin/arsip
    |
    | Name:
    | mesin.arsip
    |
    */

    public function arsip(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $gedungId = $request->filled('gedung')
            ? (int) $request->input('gedung')
            : null;

        $query = Mesin::onlyTrashed()->with('line.gedung');
        $this->applySearchFilter($query, $search);
        $this->applyGedungFilter($query, $gedungId);

        $mesin = $query
            ->orderByDesc('deleted_at')
            ->paginate(10)
            ->withQueryString();

        // Pilihan filter mengikuti gedung yang benar-benar memiliki mesin arsip.
        $gedungs = Gedung::query()
            ->whereHas('lines.mesins', function ($query) {
                $query->onlyTrashed();
            })
            ->orderBy('nama_gedung')
            ->get();

        return view('mesin.arsip', compact('mesin', 'gedungs'));
    }


    /*
    |--------------------------------------------------------------------------
    | Pulihkan Mesin dari Arsip
    |--------------------------------------------------------------------------
    |
    | Route:
    | PUT /mesin/{mesin}/restore
    |
    | Name:
    | mesin.restore
    |
    */

    public function restore($id)
    {
        /*
         * Cari mesin yang memang berada di arsip.
         */
        $mesin = Mesin::onlyTrashed()
            ->findOrFail($id);

        $before = $mesin->toArray();

        /*
         * Pulihkan mesin.
         * Kolom deleted_at akan menjadi NULL.
         */
        $mesin->restore();

        $after = $mesin->fresh()->toArray();

        AuditLogger::write(
            'Memulihkan mesin dari arsip',
            'mesin',
            $mesin->id_mesin,
            $before,
            $after
        );

        return redirect()
            ->route('mesin.arsip')
            ->with(
                'success',
                'Mesin berhasil dikembalikan dari arsip.'
            );
    }
}
