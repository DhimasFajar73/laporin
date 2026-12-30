<?php

namespace App\Http\Controllers;

use App\Http\Requests\Leader\VerifyLaporanRequest;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\LeaderLine;
use App\Models\LineProduksi;
use App\Models\User;
use App\Services\Laporan\KondisiMesinService;
use App\Services\Laporan\RepairService;
use App\Services\Laporan\VerificationService;
use App\Services\Notifications\LaporanNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LeaderLaporanController extends Controller
{
    public function __construct(
        protected VerificationService $verificationService,
        protected RepairService $repairService,
        protected LaporanNotifier $notifier
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Penempatan Aktif Leader
    |--------------------------------------------------------------------------
    */

    private function assignedLineIds(): array
    {
        return LeaderLine::where(
            'id_user',
            auth()->user()->id_user
        )
            ->where(function ($query) {
                $query->whereNull('tanggal_bergabung')
                    ->orWhereDate(
                        'tanggal_bergabung',
                        '<=',
                        now()->toDateString()
                    );
            })
            ->where(function ($query) {
                $query->whereNull('tanggal_berakhir')
                    ->orWhereDate(
                        'tanggal_berakhir',
                        '>=',
                        now()->toDateString()
                    );
            })
            ->pluck('id_line_produksi')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function ensureActivePlacement(): void
    {
        abort_if(
            empty($this->assignedLineIds()),
            403,
            'Anda belum memiliki penempatan line produksi yang aktif.'
        );
    }

    /**
     * Memastikan laporan berada pada line yang menjadi penempatan Leader.
     */
    private function ensureReportPlacement(
        LaporanKerusakan $laporan
    ): void {
        abort_unless(
            in_array(
                (int) $laporan->id_line_produksi,
                $this->assignedLineIds(),
                true
            ),
            403,
            'Anda tidak memiliki akses untuk mengelola laporan pada line ini.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Status Laporan yang Dapat Dialihkan
    |--------------------------------------------------------------------------
    */

    private function handoverAllowedStatuses(): array
    {
        return LaporanKerusakan::STATUS_DIKERJAKAN;
    }

    /*
    |--------------------------------------------------------------------------
    | Pengurutan Laporan
    |--------------------------------------------------------------------------
    */

    private function prioritizeAssignedLines($query): void
    {
        $lineIds = $this->assignedLineIds();

        if (!empty($lineIds)) {
            $placeholders = implode(
                ', ',
                array_fill(0, count($lineIds), '?')
            );

            $query->orderByRaw(
                "CASE
                    WHEN id_line_produksi IN ($placeholders) THEN 0
                    ELSE 1
                END ASC",
                $lineIds
            );
        }
    }

    private function prioritizeUrgency($query): void
    {
        $query->orderByRaw("
            CASE
                WHEN LOWER(tingkat_urgensi) LIKE '%kritis%' THEN 1
                WHEN LOWER(tingkat_urgensi) LIKE '%tinggi%' THEN 2
                WHEN LOWER(tingkat_urgensi) LIKE '%sedang%' THEN 3
                WHEN LOWER(tingkat_urgensi) LIKE '%rendah%' THEN 4
                ELSE 5
            END ASC
        ");
    }

    /*
    |--------------------------------------------------------------------------
    | Daftar Laporan Leader
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $assignedLineIds = $this->assignedLineIds();

        $query = LaporanKerusakan::with([
            'user',
            'mesin',
            'line.gedung',
            'teknisiAktif',
        ])->bolehDibukaLeader($request->user());

        // Pencarian laporan.
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where(
                    'nomor_tiket',
                    'like',
                    "%{$search}%"
                )
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where(
                            'nama_user',
                            'like',
                            "%{$search}%"
                        );
                    })
                    ->orWhereHas('mesin', function ($m) use ($search) {
                        $m->where(
                            'nama_mesin',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        }

        // Filter gedung.
        if ($request->filled('gedung')) {
            $query->whereHas('line', function ($q) use ($request) {
                $q->where(
                    'id_gedung',
                    $request->gedung
                );
            });
        }

        // Filter line.
        if ($request->filled('line')) {
            $query->where(
                'id_line_produksi',
                $request->input('line')
            );
        }

        // Jumlah pada tab dihitung sebelum tab status dipilih.
        $jumlah = LaporanKerusakan::jumlahPerStatus($query);

        // Filter status.
        if ($request->filled('status')) {
            $query->where(
                'status_laporan',
                $request->input('status')
            );
        }

        $sort = $request->input('sort', 'priority');

        $statusPriority = "
            CASE status_laporan
                WHEN 'menunggu_verifikasi_leader'  THEN 1
                WHEN 'menunggu_verifikasi_selesai' THEN 2
                WHEN 'perbaikan_ulang'             THEN 3
                WHEN 'disetujui_leader'            THEN 4
                WHEN 'diambil_teknisi'             THEN 5
                WHEN 'selesai'                     THEN 6
                WHEN 'ditolak_leader'              THEN 7
                ELSE 99
            END ASC
        ";

        switch ($sort) {
            case 'status':
                $query->orderByRaw($statusPriority);
                $this->prioritizeAssignedLines($query);
                $query->orderByDesc('updated_at');
                break;

            case 'urgency':
                $this->prioritizeUrgency($query);
                $this->prioritizeAssignedLines($query);
                $query->orderByDesc('updated_at');
                break;

            case 'latest':
                $query->orderByDesc('tanggal_lapor');
                break;

            case 'oldest':
                $query->orderBy('tanggal_lapor');
                break;

            case 'priority':
            default:
                $query->orderByRaw($statusPriority);
                $this->prioritizeAssignedLines($query);
                $this->prioritizeUrgency($query);
                $query->orderByDesc('updated_at');
                break;
        }

        $laporan = $query
            ->paginate(12)
            ->withQueryString();

        $gedungs = Gedung::orderBy('nama_gedung')->get();

        $lines = LineProduksi::orderBy('kode_line')->get();

        // Laporan pada halaman ini yang boleh diverifikasi Leader yang masuk.
        $menunggu = LaporanKerusakan::menungguVerifikasiOleh(auth()->user());
        $bisaDiverifikasi = (clone $menunggu)
            ->whereKey($laporan->getCollection()->modelKeys())
            ->pluck('id_laporan_kerusakan')
            ->all();

        return view('leader.index', [
            'jumlah' => $jumlah,
            'jumlahMenunggu' => $menunggu->count(),
            'bisaDiverifikasi' => $bisaDiverifikasi,
            'laporan' => $laporan,
            'assignedLineIds' => $assignedLineIds,
            'gedungs' => $gedungs,
            'lines' => $lines,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Daftar Laporan untuk Pengalihan Teknisi
    |--------------------------------------------------------------------------
    */

    public function handoverIndex(Request $request)
    {
        abort_unless(
            auth()->user()->hasPermission('laporan.verify'),
            403,
            'Anda tidak memiliki hak untuk mengalihkan teknisi.'
        );

        $this->ensureActivePlacement();

        $assignedLineIds = $this->assignedLineIds();

        $query = LaporanKerusakan::with([
            'user',
            'mesin',
            'line.gedung',
            'teknisiAktif.role',
        ])
            ->whereIn(
                'id_line_produksi',
                $assignedLineIds
            )
            ->whereIn(
                'status_laporan',
                $this->handoverAllowedStatuses()
            )
            ->whereNotNull('id_teknisi_aktif');

        $total = (clone $query)->count();

        // Pencarian laporan, mesin, pelapor, dan teknisi.
        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where(
                    'nomor_tiket',
                    'like',
                    "%{$search}%"
                )
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where(
                            'nama_user',
                            'like',
                            "%{$search}%"
                        );
                    })
                    ->orWhereHas('mesin', function ($mesinQuery) use ($search) {
                        $mesinQuery->where(
                            'nama_mesin',
                            'like',
                            "%{$search}%"
                        );
                    })
                    ->orWhereHas('teknisiAktif', function ($teknisiQuery) use ($search) {
                        $teknisiQuery->where(
                            'nama_user',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        }

        // Filter gedung.
        if ($request->filled('gedung')) {
            $query->whereHas('line', function ($lineQuery) use ($request) {
                $lineQuery->where(
                    'id_gedung',
                    $request->input('gedung')
                );
            });
        }

        // Filter line.
        if ($request->filled('line')) {
            $query->where(
                'id_line_produksi',
                $request->input('line')
            );
        }

        // Filter status.
        if ($request->filled('status')) {
            $query->where(
                'status_laporan',
                $request->input('status')
            );
        }

        $laporan = $query
            ->orderByDesc('updated_at')
            ->paginate(10)
            ->withQueryString();

        // Ambil gedung yang memiliki line penempatan Leader.
        $gedungIds = LineProduksi::whereIn(
            'id_line_produksi',
            $assignedLineIds
        )
            ->pluck('id_gedung')
            ->unique()
            ->values();

        $gedungs = Gedung::whereIn(
            'id_gedung',
            $gedungIds
        )
            ->orderBy('nama_gedung')
            ->get();

        // Ambil line yang menjadi penempatan Leader.
        $lines = LineProduksi::whereIn(
            'id_line_produksi',
            $assignedLineIds
        )
            ->orderBy('kode_line')
            ->get();

        $statuses = $this->handoverAllowedStatuses();

        return view('leader.laporan.handover-index', compact(
            'laporan',
            'gedungs',
            'lines',
            'statuses',
            'total'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Verifikasi Awal
    |--------------------------------------------------------------------------
    */

    public function verify(
        VerifyLaporanRequest $request,
        LaporanKerusakan $laporan
    ) {
        abort_unless(
            $laporan->status_laporan === 'menunggu_verifikasi_leader',
            422,
            'Laporan ini tidak sedang menunggu verifikasi awal.'
        );

        $this->verificationService->verifyInitial(
            $laporan,
            $request->validated(),
            auth()->user()
        );

        return back()->with(
            'success',
            $request->validated()['hasil_verifikasi'] === 'disetujui'
                ? 'Laporan berhasil disetujui dan tingkat urgensi diperbarui.'
                : 'Laporan ditolak. Tingkat urgensi tetap seperti sebelumnya.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verifikasi Akhir
    |--------------------------------------------------------------------------
    */

    public function finalVerify(
        VerifyLaporanRequest $request,
        LaporanKerusakan $laporan
    ) {
        abort_unless(
            $laporan->status_laporan === 'menunggu_verifikasi_selesai',
            422,
            'Laporan ini tidak sedang menunggu verifikasi akhir.'
        );

        abort_unless(
            $laporan->bisaDiverifikasiAkhirOleh(auth()->user()),
            403,
            'Verifikasi akhir dilakukan Leader yang menyetujui verifikasi awal. Leader lain di line yang sama dapat menggantikan bila Leader tersebut sudah keluar atau pindah.'
        );

        $this->verificationService->verifyFinal(
            $laporan,
            $request->validated(),
            auth()->user()
        );

        return back()->with(
            'success',
            $request->validated()['hasil_verifikasi'] === 'disetujui'
                ? 'Perbaikan berhasil diverifikasi dan diselesaikan.'
                : 'Laporan dikembalikan untuk perbaikan ulang.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Form Pengalihan Teknisi
    |--------------------------------------------------------------------------
    */

    public function handoverForm(LaporanKerusakan $laporan)
    {
        abort_unless(
            auth()->user()->hasPermission('laporan.verify'),
            403,
            'Anda tidak memiliki hak untuk mengalihkan teknisi.'
        );

        $this->ensureActivePlacement();
        $this->ensureReportPlacement($laporan);

        abort_unless(
            in_array(
                $laporan->status_laporan,
                $this->handoverAllowedStatuses(),
                true
            ),
            422,
            'Laporan tidak dapat dialihkan pada status saat ini.'
        );

        abort_if(
            !$laporan->id_teknisi_aktif,
            422,
            'Laporan belum memiliki teknisi penanggung jawab.'
        );

        // Ambil teknisi aktif dengan permission laporan.repair dari semua line.
        $teknisi = User::query()
            ->with('role')
            ->where('status_aktif', true)
            ->where(
                'id_user',
                '!=',
                $laporan->id_teknisi_aktif
            )
            ->orderBy('nama_user')
            ->get()
            ->filter(function ($user) {
                return $user->isActive()
                    && $user->hasPermission('laporan.repair');
            })
            ->values();

        $laporan->load([
            'user',
            'mesin',
            'line.gedung',
            'teknisiAktif',
        ]);

        return view(
            'leader.laporan.handover',
            compact('laporan', 'teknisi')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Proses Pengalihan Teknisi
    |--------------------------------------------------------------------------
    */

    public function handover(
        Request $request,
        LaporanKerusakan $laporan
    ) {
        abort_unless(
            auth()->user()->hasPermission('laporan.verify'),
            403,
            'Anda tidak memiliki hak untuk mengalihkan teknisi.'
        );

        $this->ensureActivePlacement();
        $this->ensureReportPlacement($laporan);

        $data = $request->validate([
            'id_teknisi_baru' => [
                'required',
                'integer',
                Rule::exists('users', 'id_user'),
            ],
            'alasan' => [
                'required',
                'string',
                'max:1000',
            ],
        ], [
            'id_teknisi_baru.required' => 'Teknisi tujuan wajib dipilih.',
            'id_teknisi_baru.integer' => 'ID teknisi tidak valid.',
            'id_teknisi_baru.exists' => 'Teknisi yang dipilih tidak ditemukan.',
            'alasan.required' => 'Alasan pengalihan wajib diisi.',
            'alasan.max' => 'Alasan pengalihan maksimal 1000 karakter.',
        ]);

        abort_unless(
            in_array(
                $laporan->status_laporan,
                $this->handoverAllowedStatuses(),
                true
            ),
            422,
            'Laporan tidak dapat dialihkan pada status saat ini.'
        );

        abort_if(
            !$laporan->id_teknisi_aktif,
            422,
            'Laporan belum memiliki teknisi penanggung jawab.'
        );

        $laporan = $this->repairService->handover(
            $laporan,
            (int) $data['id_teknisi_baru'],
            (int) auth()->user()->id_user,
            $data['alasan']
        );

        $namaTeknisiBaru = $laporan->teknisiAktif?->nama_user
            ?? 'teknisi baru';

        return redirect()
            ->route(
                'leader.laporan.show',
                $laporan->id_laporan_kerusakan
            )
            ->with(
                'success',
                "Laporan berhasil dialihkan kepada {$namaTeknisiBaru}."
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Ubah Tingkat Urgensi
    |--------------------------------------------------------------------------
    */

    public function updateUrgency(
        Request $request,
        LaporanKerusakan $laporan
    ) {
        $this->ensureActivePlacement();
        $this->ensureReportPlacement($laporan);

        $urgencies = array_keys(
            config('laporin.urgencies', [])
        );

        abort_if(
            empty($urgencies),
            500,
            'Konfigurasi tingkat urgensi belum tersedia.'
        );

        $data = $request->validate([
            'tingkat_urgensi' => [
                'required',
                Rule::in($urgencies),
            ],
        ]);

        $before = $laporan->toArray();

        $urgensiBerubah = DB::transaction(function () use ($laporan, $data) {
            $laporanTerkunci = LaporanKerusakan::whereKey(
                $laporan->getKey()
            )
                ->lockForUpdate()
                ->firstOrFail();

            $urgensiLama = (string) $laporanTerkunci->tingkat_urgensi;

            $laporanTerkunci->update([
                'tingkat_urgensi' => $data['tingkat_urgensi'],
            ]);

            $berubah = $laporanTerkunci->wasChanged('tingkat_urgensi');

            if ($berubah) {
                app(KondisiMesinService::class)->saatUrgensiBerubah($laporanTerkunci, $urgensiLama);
            }

            return $berubah;
        });

        $laporan = $laporan->fresh();

        \App\Support\AuditLogger::write(
            'Perubahan tingkat urgensi laporan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            $before,
            $laporan->toArray()
        );

        if ($urgensiBerubah) {
            $this->notifyUrgencyChanged($laporan);
        }

        event(
            new \App\Events\LaporanUpdated(
                $laporan,
                'leader_urgency_update'
            )
        );

        return back()->with(
            'success',
            'Tingkat urgensi laporan berhasil diperbarui.'
        );
    }

    /**
     * Kabari teknisi yang sedang mengerjakan. Laporan yang belum diambil atau
     * pekerjaannya sudah selesai tidak memerlukan pemberitahuan ini.
     */
    private function notifyUrgencyChanged(LaporanKerusakan $laporan): void
    {
        if (!in_array($laporan->status_laporan, $this->handoverAllowedStatuses(), true)) {
            return;
        }

        $teknisi = User::find($laporan->responsibleTechnicianId());

        if ($teknisi) {
            $this->notifier->notify(
                $teknisi,
                $laporan,
                "Tingkat urgensi laporan {$laporan->nomor_tiket} diubah menjadi {$laporan->urgencyLabel()}.",
                'urgensi:' . Str::ulid()
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Riwayat Verifikasi
    |--------------------------------------------------------------------------
    */

    public function history(Request $request)
    {
        $user = auth()->user();

        $assignedLineIds = $this->assignedLineIds();

        $query = LaporanKerusakan::query()
            ->with([
                'user',
                'mesin',
                'line.gedung',

                'verifikasiAwal' => function ($query) use ($user) {
                    $query->where(
                        'id_leader',
                        $user->id_user
                    );
                },
                'verifikasiAwal.leader',

                'verifikasiAkhir' => function ($query) use ($user) {
                    $query->where(
                        'id_leader',
                        $user->id_user
                    );
                },
                'verifikasiAkhir.leader',
            ])
            ->whereHas('verifikasi', function ($query) use ($user) {
                $query->where(
                    'id_leader',
                    $user->id_user
                );
            });

        $total = (clone $query)->count();

        // Pencarian.
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($query) use ($search) {
                $query->where(
                    'nomor_tiket',
                    'like',
                    "%{$search}%"
                )
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where(
                            'nama_user',
                            'like',
                            "%{$search}%"
                        );
                    })
                    ->orWhereHas('mesin', function ($mesinQuery) use ($search) {
                        $mesinQuery->where(
                            'nama_mesin',
                            'like',
                            "%{$search}%"
                        );
                    })
                    ->orWhereHas('line', function ($lineQuery) use ($search) {
                        $lineQuery->where(
                            'nama_line_produksi',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        }

        // Filter gedung.
        if ($request->filled('gedung')) {
            $query->whereHas('line', function ($q) use ($request) {
                $q->where(
                    'id_gedung',
                    $request->input('gedung')
                );
            });
        }

        // Filter line.
        if ($request->filled('line')) {
            $query->where(
                'id_line_produksi',
                $request->input('line')
            );
        }

        // Filter jenis verifikasi.
        if ($request->filled('jenis')) {
            $jenisInput = $request->input('jenis');

            abort_unless(
                in_array($jenisInput, ['awal', 'akhir'], true),
                422,
                'Jenis verifikasi tidak valid.'
            );

            $jenis = $jenisInput === 'awal'
                ? 'verifikasi_awal'
                : 'verifikasi_akhir';

            $query->whereHas('verifikasi', function ($query) use (
                $user,
                $jenis
            ) {
                $query->where(
                    'id_leader',
                    $user->id_user
                )
                    ->where(
                        'jenis_verifikasi',
                        $jenis
                    );
            });
        }

        // Jumlah pada tab dihitung sebelum tab status dipilih.
        $jumlah = LaporanKerusakan::jumlahPerStatus($query);

        // Filter status.
        if ($request->filled('status')) {
            $query->where(
                'status_laporan',
                $request->input('status')
            );
        }

        $this->prioritizeAssignedLines($query);

        $laporan = $query
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString();

        $gedungs = Gedung::orderBy('nama_gedung')->get();

        $lines = LineProduksi::orderBy('kode_line')->get();

        return view('leader.history', [
            'total' => $total,
            'jumlah' => $jumlah,
            'laporan' => $laporan,
            'assignedLineIds' => $assignedLineIds,
            'gedungs' => $gedungs,
            'lines' => $lines,
        ]);
    }
}
