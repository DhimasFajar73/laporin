<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teknisi\UpdateRepairRequest;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\LineProduksi;
use App\Models\TeknisiLine;
use App\Services\Laporan\RepairService;
use Illuminate\Http\Request;

class TeknisiLaporanController extends Controller
{
    public function __construct(
        protected RepairService $repairService
    ) {}

    private function assignedLineIds()
    {
        return TeknisiLine::where('id_user', auth()->user()->id_user)
            ->where(function ($query) {
                $query->whereNull('tanggal_bergabung')
                    ->orWhereDate('tanggal_bergabung', '<=', now()->toDateString());
            })
            ->where(function ($query) {
                $query->whereNull('tanggal_berakhir')
                    ->orWhereDate('tanggal_berakhir', '>=', now()->toDateString());
            })
            ->pluck('id_line_produksi')
            ->unique()
            ->values();
    }

    private function prioritizeAssignedLines($query)
    {
        $placements = TeknisiLine::with([
            'lineProduksi',
            'shift',
        ])
            ->where('id_user', auth()->user()->id_user)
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
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (!empty($lineIds)) {
            $placeholders = implode(
                ', ',
                array_fill(0, count($lineIds), '?')
            );

            $query->orderByRaw(
                "CASE
                    WHEN laporan_kerusakan.id_line_produksi IN ($placeholders)
                    THEN 0
                    ELSE 1
                END ASC",
                $lineIds
            );
        }

        if (!empty($buildingIds)) {
            $placeholders = implode(
                ', ',
                array_fill(0, count($buildingIds), '?')
            );

            $query->orderByRaw(
                "CASE WHEN laporan_kerusakan.id_line_produksi IN (
                    SELECT lp.id_line_produksi
                    FROM line_produksi AS lp
                    WHERE lp.id_gedung IN ($placeholders)
                ) THEN 0 ELSE 1 END ASC",
                $buildingIds
            );
        }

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
                $shiftConditions[] =
                    '(TIME(laporan_kerusakan.tanggal_lapor) >= ?
                    AND TIME(laporan_kerusakan.tanggal_lapor) < ?)';
            } else {
                $shiftConditions[] =
                    '(TIME(laporan_kerusakan.tanggal_lapor) >= ?
                    OR TIME(laporan_kerusakan.tanggal_lapor) < ?)';
            }

            $shiftBindings[] = $start;
            $shiftBindings[] = $end;
        }

        if (!empty($shiftConditions)) {
            $query->orderByRaw(
                'CASE WHEN (' . implode(' OR ', $shiftConditions) .
                ') THEN 0 ELSE 1 END ASC',
                $shiftBindings
            );
        }

        $priorityCases = [];
        $priorityBindings = [];

        foreach ($placements as $placement) {
            if ($placement->prioritas === null) {
                continue;
            }

            $priorityCases[] =
                'WHEN ? = laporan_kerusakan.id_line_produksi THEN ?';

            $priorityBindings[] = $placement->id_line_produksi;
            $priorityBindings[] = $placement->prioritas;
        }

        if (!empty($priorityCases)) {
            $query->orderByRaw(
                'CASE ' . implode(' ', $priorityCases) .
                ' ELSE 999999 END ASC',
                $priorityBindings
            );
        }

        return $query;
    }

    public function index(Request $request)
    {
        $myLineIds = $this->assignedLineIds()->toArray();
        $userId = auth()->user()->id_user;

        $query = LaporanKerusakan::with([
            'user',
            'mesin',
            'line.gedung',
            'teknisiAktif',
        ])->where(function ($q) use ($userId) {

            // Tiket antrean yang belum diambil.
            $q->where('status_laporan', 'disetujui_leader')

                // Tiket yang menjadi tanggung jawab teknisi login.
                ->orWhere(function ($q2) use ($userId) {
                    $q2->whereIn('status_laporan', [
                        'diambil_teknisi',
                        'dalam_pengecekan',
                        'menunggu_sparepart',
                        'sedang_diperbaiki',
                        'perbaikan_ulang',
                    ])
                        ->where('id_teknisi_aktif', $userId);
                });
        });

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nomor_tiket', 'like', "%{$search}%")
                    ->orWhereHas('mesin', fn ($m) =>
                        $m->where('nama_mesin', 'like', "%{$search}%")
                    )
                    ->orWhereHas('user', fn ($u) =>
                        $u->where('nama_user', 'like', "%{$search}%")
                    );
            });
        }

        if ($request->filled('gedung')) {
            $query->whereHas('line', fn ($q) =>
                $q->where('id_gedung', $request->gedung)
            );
        }

        if ($request->filled('line')) {
            $query->where('id_line_produksi', $request->line);
        }

        if ($request->filled('status')) {
            if ($request->status === 'antrean') {
                $query->where('status_laporan', 'disetujui_leader');
            } elseif ($request->status === 'dikerjakan') {
                $query->whereIn('status_laporan', [
                    'diambil_teknisi',
                    'dalam_pengecekan',
                    'menunggu_sparepart',
                    'sedang_diperbaiki',
                ])
                    ->where('id_teknisi_aktif', $userId);
            } elseif ($request->status === 'perbaikan_ulang') {
                $query->where('status_laporan', 'perbaikan_ulang')
                    ->where('id_teknisi_aktif', $userId);
            }
        }

        $this->prioritizeAssignedLines($query);

        if ($request->sort === 'terlama') {
            $query->orderBy('updated_at', 'asc');
        } elseif ($request->sort === 'prioritas') {
            $query->orderByRaw(
                "FIELD(tingkat_urgensi, 'kritis', 'tinggi', 'sedang', 'rendah') ASC"
            );
        } else {
            $query->orderByDesc('updated_at');
        }

        $laporan = $query->paginate(12)->withQueryString();

        $gedungs = Gedung::orderBy('nama_gedung')->get();
        $lines = LineProduksi::orderBy('kode_line')->get();

        return view('teknisi.index', compact(
            'laporan',
            'gedungs',
            'lines',
            'myLineIds'
        ));
    }

    public function take(Request $request, LaporanKerusakan $laporan)
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' =>
                'Password wajib diisi untuk mengambil laporan.',
        ]);

        try {
            $berhasil = $this->repairService->take(
                $laporan,
                $data['password'],
                (int) auth()->user()->id_user
            );

            if (!$berhasil) {
                return back()->withErrors([
                    'laporan' => 'Gagal mengambil laporan. Password salah atau tiket sudah diambil.',
                ]);
            }

            return back()->with(
                'success',
                'Laporan berhasil diambil.'
            );
        } catch (\Throwable $e) {
            return back()->withErrors([
                'laporan' => $e->getMessage(),
            ]);
        }
    }

    public function update(
        UpdateRepairRequest $request,
        LaporanKerusakan $laporan
    ) {
        try {
            $this->repairService->update(
                $laporan,
                $request->validated(),
                (int) auth()->user()->id_user
            );

            return back()->with(
                'success',
                'Status perbaikan berhasil diperbarui.'
            );
        } catch (\Throwable $e) {
            return back()->with(
                'warning',
                $e->getMessage()
            );
        }
    }
}