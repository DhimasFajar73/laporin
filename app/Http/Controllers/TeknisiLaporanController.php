<?php

namespace App\Http\Controllers;

use App\Events\LaporanUpdated;
use App\Models\LaporanKerusakan;
use App\Models\RiwayatPerbaikan;
use App\Models\TeknisiLine;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class TeknisiLaporanController extends Controller
{
    /**
     * Mengambil ID line produksi yang menjadi penempatan aktif Teknisi.
     */
    private function assignedLineIds()
    {
        return TeknisiLine::where('id_user', auth()->id())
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
            ->values();
    }

    /**
     * Teknisi wajib memiliki penempatan aktif.
     * Penempatan tidak membatasi akses ke laporan line lain.
     */
    private function ensureActivePlacement(): void
    {
        abort_if(
            $this->assignedLineIds()->isEmpty(),
            403,
            'Anda belum memiliki penempatan line produksi yang aktif.'
        );
    }


    /**
     * Memprioritaskan antrean berdasarkan:
     * 1. Line penempatan aktif Teknisi.
     * 2. Gedung dari line penempatan aktif.
     * 3. Shift yang sesuai dengan waktu laporan dibuat.
     * 4. Nilai prioritas penempatan line.
     *
     * Laporan dari line lain tetap ditampilkan.
     */
    private function prioritizeAssignedLines($query)
    {
        $placements = TeknisiLine::with(['lineProduksi', 'shift'])
            ->where('id_user', auth()->id())
            ->where(function ($q) {
                $q->whereNull('tanggal_bergabung')
                    ->orWhereDate('tanggal_bergabung', '<=', now()->toDateString());
            })
            ->where(function ($q) {
                $q->whereNull('tanggal_berakhir')
                    ->orWhereDate('tanggal_berakhir', '>=', now()->toDateString());
            })
            ->get();

        $lineIds = $placements->pluck('id_line_produksi')
            ->unique()
            ->values()
            ->all();

        $buildingIds = $placements
            ->map(fn ($placement) => $placement->lineProduksi?->id_gedung)
            ->filter(fn ($id) => $id !== null)
            ->unique()
            ->values()
            ->all();

        // Prioritas pertama: line yang ditugaskan kepada teknisi.
        if (!empty($lineIds)) {
            $placeholders = implode(', ', array_fill(0, count($lineIds), '?'));

            $query->orderByRaw(
                "CASE
                    WHEN laporan_kerusakan.id_line_produksi IN ($placeholders) THEN 0
                    ELSE 1
                END ASC",
                $lineIds
            );
        }

        // Prioritas kedua: gedung tempat line penempatan berada.
        if (!empty($buildingIds)) {
            $placeholders = implode(', ', array_fill(0, count($buildingIds), '?'));

            $query->orderByRaw(
                "CASE
                    WHEN laporan_kerusakan.id_line_produksi IN (
                        SELECT lp.id_line_produksi
                        FROM line_produksi AS lp
                        WHERE lp.id_gedung IN ($placeholders)
                    ) THEN 0
                    ELSE 1
                END ASC",
                $buildingIds
            );
        }

        // Prioritas ketiga: laporan yang dibuat pada jam shift penempatan.
        $shiftConditions = [];
        $shiftBindings = [];

        foreach ($placements as $placement) {
            $shift = $placement->shift;

            if (!$shift || !$shift->jam_mulai || !$shift->jam_selesai) {
                continue;
            }

            $start = $shift->jam_mulai;
            $end = $shift->jam_selesai;

            if ($start <= $end) {
                $shiftConditions[] = '(
                    TIME(laporan_kerusakan.tanggal_lapor) >= ?
                    AND TIME(laporan_kerusakan.tanggal_lapor) < ?
                )';

                $shiftBindings[] = $start;
                $shiftBindings[] = $end;
            } else {
                // Shift malam, misalnya 22:00 sampai 06:00.
                $shiftConditions[] = '(
                    TIME(laporan_kerusakan.tanggal_lapor) >= ?
                    OR TIME(laporan_kerusakan.tanggal_lapor) < ?
                )';

                $shiftBindings[] = $start;
                $shiftBindings[] = $end;
            }
        }

        if (!empty($shiftConditions)) {
            $query->orderByRaw(
                'CASE WHEN (' . implode(' OR ', $shiftConditions) . ')
                    THEN 0 ELSE 1 END ASC',
                $shiftBindings
            );
        }

        // Prioritas keempat: nilai prioritas penempatan line.
        $priorityCases = [];
        $priorityBindings = [];

        foreach ($placements as $placement) {
            if ($placement->prioritas === null) {
                continue;
            }

            $priorityCases[] = 'WHEN ? = laporan_kerusakan.id_line_produksi THEN ?';
            $priorityBindings[] = $placement->id_line_produksi;
            $priorityBindings[] = $placement->prioritas;
        }

        if (!empty($priorityCases)) {
            $query->orderByRaw(
                'CASE ' . implode(' ', $priorityCases) . ' ELSE 999999 END ASC',
                $priorityBindings
            );
        }

        return $query;
    }


    /**
     * Antrean laporan untuk Teknisi.
     */
    public function index()
    {
        $this->ensureActivePlacement();

        $query = LaporanKerusakan::with([
            'user',
            'mesin',
            'line',
        ])->whereIn('status_laporan', [
            'disetujui_leader',
            'diambil_teknisi',
            'dalam_pengecekan',
            'menunggu_sparepart',
            'sedang_diperbaiki',
            'perbaikan_ulang',
        ]);

        // Prioritas 1: line penempatan Teknisi.
        $this->prioritizeAssignedLines($query);

        // Prioritas 2: waktu pembaruan terbaru.
        $laporan = $query
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('teknisi.index', compact('laporan'));
    }

    /**
     * Mengambil laporan untuk mulai dikerjakan.
     * Teknisi wajib mengonfirmasi menggunakan password akun.
     */
    public function take(Request $request, LaporanKerusakan $laporan)
    {
        $this->ensureActivePlacement();

        // Validasi password yang dimasukkan teknisi.
        $data = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Password wajib diisi untuk mengambil laporan.',
        ]);

        // Pastikan password cocok dengan password akun yang sedang login.
        if (!Hash::check(
            $data['password'],
            auth()->user()->getAuthPassword()
        )) {
            return back()->withErrors([
                'password' => 'Password akun tidak sesuai. Silakan coba lagi.',
            ]);
        }

        $idLaporan = $laporan->id_laporan_kerusakan;

        $berhasil = DB::transaction(function () use ($idLaporan) {
            $laporanTerkunci = LaporanKerusakan::whereKey(
                $idLaporan
            )->lockForUpdate()->firstOrFail();

            abort_unless(
                $laporanTerkunci->status_laporan === 'disetujui_leader',
                422,
                'Laporan tidak tersedia untuk diambil.'
            );

            $pekerjaanAktif = $laporanTerkunci
                ->riwayatPerbaikan()
                ->where('status_pekerjaan', '!=', 'selesai')
                ->exists();

            if ($pekerjaanAktif) {
                return false;
            }

            $laporanTerkunci->update([
                'status_laporan' => 'diambil_teknisi',
            ]);

            RiwayatPerbaikan::create([
                'id_laporan_kerusakan' =>
                    $laporanTerkunci->id_laporan_kerusakan,
                'id_user' => auth()->id(),
                'status_pekerjaan' => 'pending',
                'waktu_mulai' => now(),
            ]);

            return true;
        });

        if (!$berhasil) {
            return back()->withErrors([
                'laporan' =>
                    'Laporan sudah diambil atau sedang dikerjakan teknisi lain.',
            ]);
        }

        $laporan = $laporan->fresh();

        AuditLogger::write(
            'Mengambil laporan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            null,
            $laporan->toArray()
        );

        event(new LaporanUpdated($laporan, 'taken'));

        return back()->with(
            'success',
            'Laporan berhasil diambil.'
        );
    }

    /**
     * Memperbarui proses perbaikan.
     * Hanya Teknisi yang mengambil pekerjaan aktif yang dapat memperbarui.
     */
    public function update(
        Request $request,
        LaporanKerusakan $laporan
    ) {
        $this->ensureActivePlacement();

        // Ubah abort(422) menjadi return back() dengan pesan warning
        if (!in_array(
            $laporan->status_laporan,
            [
                'diambil_teknisi',
                'dalam_pengecekan',
                'menunggu_sparepart',
                'sedang_diperbaiki',
                'perbaikan_ulang',
            ],
            true
        )) {
            return back()->with('warning', 'Status laporan tidak memungkinkan pembaruan perbaikan. Mungkin laporan ini sudah selesai dikerjakan atau sedang menunggu verifikasi Leader.');
        }

        $data = $request->validate([
            'status_pekerjaan' => [
                'required',
                Rule::in(array_keys(
                    config('laporin.repair_statuses', [])
                )),
            ],
            'tindakan' => ['nullable', 'string'],
            'sparepart_diganti' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'waktu_mulai' => ['nullable', 'date'],
            'waktu_selesai' => ['nullable', 'date'],
        ]);

        $newReportStatus = $data['status_pekerjaan'] === 'selesai'
            ? 'menunggu_verifikasi_selesai'
            : $data['status_pekerjaan'];

        $before = $laporan->toArray();

        // Ganti abort(422) di dalam DB::transaction juga
        try {
            DB::transaction(function () use (
                $data,
                $laporan,
                $newReportStatus
            ) {
                $laporanTerkunci = LaporanKerusakan::whereKey(
                    $laporan->id_laporan_kerusakan
                )->lockForUpdate()->firstOrFail();

                if (!in_array(
                    $laporanTerkunci->status_laporan,
                    [
                        'diambil_teknisi',
                        'dalam_pengecekan',
                        'menunggu_sparepart',
                        'sedang_diperbaiki',
                        'perbaikan_ulang',
                    ],
                    true
                )) {
                    throw new \Exception('Status laporan sudah berubah. Muat ulang halaman.');
                }

                $last = $laporanTerkunci
                    ->riwayatPerbaikan()
                    ->latest('id_riwayat')
                    ->first();

                if (!$last
                    || (string) $last->id_user !== (string) auth()->id()
                    || $last->status_pekerjaan === 'selesai'
                ) {
                    throw new \Exception('Anda tidak memiliki akses untuk memperbarui pekerjaan ini.');
                }

                $laporanTerkunci->update([
                    'status_laporan' => $newReportStatus,
                ]);

                RiwayatPerbaikan::create([
                    'id_laporan_kerusakan' =>
                        $laporanTerkunci->id_laporan_kerusakan,
                    'id_user' => auth()->id(),
                    'status_pekerjaan' => $data['status_pekerjaan'],
                    'tindakan' => $data['tindakan'] ?? null,
                    'sparepart_diganti' =>
                        $data['sparepart_diganti'] ?? null,
                    'waktu_mulai' => !empty($data['waktu_mulai'])
                        ? Carbon::parse($data['waktu_mulai'])
                        : now(),
                    'waktu_selesai' => !empty($data['waktu_selesai'])
                        ? Carbon::parse($data['waktu_selesai'])
                        : (
                            $data['status_pekerjaan'] === 'selesai'
                                ? now()
                                : null
                        ),
                    'catatan' => $data['catatan'] ?? null,
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('warning', $e->getMessage());
        }

        $laporan = $laporan->fresh();

        AuditLogger::write(
            'Memperbarui proses perbaikan',
            'laporan_kerusakan',
            $laporan->id_laporan_kerusakan,
            $before,
            $laporan->toArray()
        );

        event(new LaporanUpdated($laporan, 'repair_update'));

        return back()->with(
            'success',
            'Status perbaikan berhasil diperbarui.'
        );
    }
}