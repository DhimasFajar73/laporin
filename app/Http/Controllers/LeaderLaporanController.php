<?php

namespace App\Http\Controllers;

use App\Events\LaporanUpdated;
use App\Models\LaporanKerusakan;
use App\Models\LeaderLine;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use App\Notifications\LaporanStatusNotification;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeaderLaporanController extends Controller
{
    /**
     * Mengambil line produksi yang menjadi penempatan aktif Leader.
     */
    private function assignedLineIds(): array
    {
        return LeaderLine::where('id_user', auth()->id())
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
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Leader wajib memiliki setidaknya satu penempatan aktif.
     * Penempatan tidak membatasi akses laporan ke line lain.
     */
    private function ensureActivePlacement(): void
    {
        abort_if(
            empty($this->assignedLineIds()),
            403,
            'Anda belum memiliki penempatan line produksi yang aktif.'
        );
    }

    /**
     * Memprioritaskan laporan dari line penempatan Leader.
     * Laporan dari line lain tetap masuk dalam hasil query.
     */
    private function prioritizeAssignedLines($query)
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

        return $query;
    }

    /**
     * Antrean laporan yang dapat ditinjau Leader.
     */
    public function index(Request $request) // <-- Tambahkan Request $request
    {
        $this->ensureActivePlacement();

        $query = LaporanKerusakan::with([
            'user',
            'mesin',
            'line',
        ]);

        // =========================================================
        // REVISI: HAPUS ATAU KOMENTARI BARIS DI BAWAH INI
        // Agar urutan status (Prioritas 2) tidak tertimpa oleh
        // urutan line penempatan.
        // =========================================================
        // $this->prioritizeAssignedLines($query);

        // --- LOGIKA FILTER PENCARIAN ---
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nomor_tiket', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($u) use ($search) {
                      $u->where('nama_user', 'like', "%{$search}%");
                  })
                  ->orWhereHas('mesin', function ($m) use ($search) {
                      $m->where('nama_mesin', 'like', "%{$search}%");
                  });
            });
        }

        // --- LOGIKA FILTER STATUS ---
        if ($request->filled('status')) {
            $query->where('status_laporan', $request->input('status'));
        }

        // Prioritas Utama: status yang membutuhkan tindakan Leader.
        // Laporan yang belum diverifikasi akan selalu berada di atas.
        $query->orderByRaw("
            CASE status_laporan
                WHEN 'menunggu_verifikasi_leader' THEN 1
                WHEN 'menunggu_verifikasi_selesai' THEN 2
                WHEN 'perbaikan_ulang' THEN 3
                WHEN 'disetujui_leader' THEN 4
                WHEN 'diambil_teknisi' THEN 5
                WHEN 'selesai' THEN 6
                WHEN 'ditolak_leader' THEN 7
                ELSE 99
            END ASC
        ");

        // Prioritas Terakhir: laporan yang terakhir diperbarui.
        $laporan = $query
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString(); // Penting agar filter tidak hilang saat pindah halaman

        return view('leader.index', compact('laporan'));
    }

  
    /**
     * Verifikasi awal laporan.
     *
     * Urgensi hanya diperbarui jika Leader menyetujui laporan.
     * Jika ditolak, urgensi tetap seperti sebelumnya.
     */
    public function verify(
        Request $request,
        LaporanKerusakan $laporan
    ) {
        $this->ensureActivePlacement();

        abort_unless(
            $laporan->status_laporan === 'menunggu_verifikasi_leader',
            422,
            'Laporan ini tidak sedang menunggu verifikasi awal.'
        );

        $urgencies = array_keys(config('laporin.urgencies', []));

        abort_if(
            empty($urgencies),
            500,
            'Konfigurasi tingkat urgensi belum tersedia.'
        );

        $data = $request->validate([
            'hasil_verifikasi' => [
                'required',
                Rule::in(['disetujui', 'ditolak']),
            ],
            'tingkat_urgensi' => [
                'required',
                Rule::in($urgencies),
            ],
            'catatan_verifikasi' => [
                'nullable',
                'string',
                'max:500',
            ],
        ]);

        // Catatan wajib jika laporan ditolak.
        if ($data['hasil_verifikasi'] === 'ditolak') {
            $request->validate([
                'catatan_verifikasi' => [
                    'required',
                    'string',
                    'max:500',
                ],
            ]);
        }

        $newStatus = $data['hasil_verifikasi'] === 'disetujui'
            ? 'disetujui_leader'
            : 'ditolak_leader';

        $before = $laporan->toArray();

        DB::transaction(function () use (
            $data,
            $laporan,
            $newStatus
        ) {
            $laporanTerkunci = LaporanKerusakan::whereKey(
                $laporan->getKey()
            )->lockForUpdate()->firstOrFail();

            abort_unless(
                $laporanTerkunci->status_laporan ===
                    'menunggu_verifikasi_leader',
                422,
                'Status laporan telah berubah. Muat ulang halaman.'
            );

            $perubahan = [
                'status_laporan' => $newStatus,
            ];

            // Urgensi hanya berubah saat laporan disetujui.
            if ($data['hasil_verifikasi'] === 'disetujui') {
                $perubahan['tingkat_urgensi'] =
                    $data['tingkat_urgensi'];
            }

            $laporanTerkunci->update($perubahan);

            // Tetap hanya membuat satu riwayat verifikasi awal.
            VerifikasiLaporan::create([
                'id_laporan_kerusakan' =>
                    $laporanTerkunci->id_laporan_kerusakan,
                'id_leader' => auth()->id(),
                'jenis_verifikasi' => 'verifikasi_awal',
                'hasil_verifikasi' => $data['hasil_verifikasi'],
                'catatan_verifikasi' =>
                    $data['catatan_verifikasi'] ?? null,
            ]);
        });

        $laporan = $laporan->fresh(['user']);

        AuditLogger::write(
            'Verifikasi awal laporan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            $before,
            $laporan->toArray()
        );

        // Beri tahu Operator yang membuat laporan.
        $laporan->user?->notify(
            new LaporanStatusNotification(
                $laporan,
                'Laporan ' . $laporan->nomor_tiket . ' '
                    . $laporan->statusLabel() . '.'
            )
        );

        // Jika disetujui, beri tahu seluruh Teknisi aktif.
        if ($newStatus === 'disetujui_leader') {
            User::whereHas('role', function ($query) {
                $query->where('nama_role', 'Teknisi');
            })
                ->where('status_aktif', true)
                ->get()
                ->each(function ($teknisi) use ($laporan) {
                    $teknisi->notify(
                        new LaporanStatusNotification(
                            $laporan,
                            'Ada laporan baru untuk antrean Teknisi: '
                                . $laporan->nomor_tiket
                        )
                    );
                });
        }

        event(new LaporanUpdated(
            $laporan,
            'leader_verification'
        ));

        return back()->with(
            'success',
            $newStatus === 'disetujui_leader'
                ? 'Laporan berhasil disetujui dan tingkat urgensi diperbarui.'
                : 'Laporan ditolak. Tingkat urgensi tetap seperti sebelumnya.'
        );
    }


    /**
     * Verifikasi akhir hasil perbaikan.
     * Berlaku untuk laporan dari semua line produksi.
     */
    public function finalVerify(
        Request $request,
        LaporanKerusakan $laporan
    ) {
        $this->ensureActivePlacement();

        abort_unless(
            $laporan->status_laporan === 'menunggu_verifikasi_selesai',
            422,
            'Laporan ini tidak sedang menunggu verifikasi akhir.'
        );

        $data = $request->validate([
            'hasil_verifikasi' => [
                'required',
                Rule::in(['disetujui', 'ditolak']),
            ],
            'catatan_verifikasi' => ['nullable', 'string'],
        ]);

        $newStatus = $data['hasil_verifikasi'] === 'disetujui'
            ? 'selesai'
            : 'perbaikan_ulang';

        $before = $laporan->toArray();

        DB::transaction(function () use (
            $data,
            $laporan,
            $newStatus
        ) {
            $laporanTerkunci = LaporanKerusakan::whereKey(
                $laporan->getKey()
            )->lockForUpdate()->firstOrFail();

            abort_unless(
                $laporanTerkunci->status_laporan ===
                    'menunggu_verifikasi_selesai',
                422,
                'Status laporan telah berubah. Muat ulang halaman.'
            );

            $laporanTerkunci->update([
                'status_laporan' => $newStatus,
            ]);

            VerifikasiLaporan::create([
                'id_laporan_kerusakan' =>
                    $laporanTerkunci->id_laporan_kerusakan,
                'id_leader' => auth()->id(),
                'jenis_verifikasi' => 'verifikasi_akhir',
                'hasil_verifikasi' => $data['hasil_verifikasi'],
                'catatan_verifikasi' =>
                    $data['catatan_verifikasi'] ?? null,
            ]);
        });

        $laporan = $laporan->fresh(['user']);

        AuditLogger::write(
            'Verifikasi akhir laporan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            $before,
            $laporan->toArray()
        );

        $laporan->user?->notify(
            new LaporanStatusNotification(
                $laporan,
                'Laporan ' . $laporan->nomor_tiket . ' '
                    . $laporan->statusLabel() . '.'
            )
        );

        event(new LaporanUpdated(
            $laporan,
            'leader_final_verification'
        ));

        return back()->with(
            'success',
            $newStatus === 'selesai'
                ? 'Perbaikan berhasil diverifikasi dan diselesaikan.'
                : 'Laporan dikembalikan untuk perbaikan ulang.'
        );
    }

    /**
     * Memperbarui tingkat urgensi laporan tanpa mengubah status.
     */
    public function updateUrgency(
        Request $request,
        LaporanKerusakan $laporan
    ) {
        $this->ensureActivePlacement();

        $urgencies = array_keys(config('laporin.urgencies', []));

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

        DB::transaction(function () use ($laporan, $data) {
            $laporanTerkunci = LaporanKerusakan::whereKey(
                $laporan->getKey()
            )->lockForUpdate()->firstOrFail();

            $laporanTerkunci->update([
                'tingkat_urgensi' => $data['tingkat_urgensi'],
            ]);
        });

        $laporan = $laporan->fresh();

        AuditLogger::write(
            'Perubahan tingkat urgensi laporan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            $before,
            $laporan->toArray()
        );

        event(new LaporanUpdated(
            $laporan,
            'leader_urgency_update'
        ));

        return back()->with(
            'success',
            'Tingkat urgensi laporan berhasil diperbarui.'
        );
    }

    /**
     * Riwayat verifikasi yang pernah dilakukan Leader ini.
     * Hanya riwayat milik Leader yang login yang ditampilkan.
     */
    public function history(Request $request)
    {
        $this->ensureActivePlacement();

        $user = auth()->user();

        $query = LaporanKerusakan::query()
            ->with([
                'user',
                'mesin',
                'line',
                'verifikasiAwal' => function ($query) use ($user) {
                    $query->where('id_leader', $user->id_user);
                },
                'verifikasiAkhir' => function ($query) use ($user) {
                    $query->where('id_leader', $user->id_user);
                },
            ])
            ->whereHas('verifikasi', function ($query) use ($user) {
                $query->where('id_leader', $user->id_user);
            });

        // Pencarian tiket, nama pelapor, mesin, atau line.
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

        // Filter status laporan.
        if ($request->filled('status')) {
            $query->where(
                'status_laporan',
                $request->input('status')
            );
        }

        // Filter jenis verifikasi yang pernah dilakukan Leader ini.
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
                $query->where('id_leader', $user->id_user)
                    ->where('jenis_verifikasi', $jenis);
            });
        }

        // Line penempatan Leader didahulukan, tanpa membatasi line lain.
        $this->prioritizeAssignedLines($query);

        $laporan = $query
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('leader.history', compact('laporan'));
    }
}