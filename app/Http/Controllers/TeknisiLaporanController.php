<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teknisi\UpdateRepairRequest;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\LineProduksi;
use App\Models\Shift;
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

    private function constrainToResponsibleTechnician($query, int $userId): void
    {
        // Data lama dapat memiliki id_teknisi_aktif NULL; penanggung jawab
        // diambil dari riwayat perbaikan terakhir.
        $query->responsibleTechnician($userId);
    }

    private function prioritizeAssignedLines($query, array $lineIds): void
    {
        $lineIds = array_values(array_unique(array_map('intval', $lineIds)));

        if (empty($lineIds)) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($lineIds), '?'));

        $query->orderByRaw(
            "CASE
                WHEN laporan_kerusakan.id_line_produksi IN ($placeholders) THEN 0
                WHEN laporan_kerusakan.id_teknisi_aktif IS NULL
                    AND NOT EXISTS (
                        SELECT 1
                        FROM riwayat_perbaikan rp
                        WHERE rp.id_laporan_kerusakan = laporan_kerusakan.id_laporan_kerusakan
                    )
                THEN 1
                ELSE 2
            END ASC",
            $lineIds
        );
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

            // Semua tiket antrean `disetujui_leader` dari seluruh line dapat
            // dilihat teknisi aktif; penempatan hanya memengaruhi urutan.
            $q->where('status_laporan', 'disetujui_leader')

                // Tiket yang menjadi tanggung jawab teknisi login.
                ->orWhere(function ($q2) use ($userId) {
                    $q2->whereIn('status_laporan', [
                        'diambil_teknisi',
                        'dalam_pengecekan',
                        'menunggu_sparepart',
                        'sedang_diperbaiki',
                        'menunggu_verifikasi_selesai',
                        'perbaikan_ulang',
                    ]);
                    $this->constrainToResponsibleTechnician($q2, $userId);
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

        // Jumlah pada tab dihitung sebelum tab dipilih.
        $jumlah = LaporanKerusakan::jumlahPerStatus($query);

        if ($request->filled('status')) {
            if ($request->status === 'antrean') {
                $query->where('status_laporan', 'disetujui_leader');
            } elseif ($request->status === 'dikerjakan') {
                $query->whereIn('status_laporan', [
                    'diambil_teknisi',
                    'dalam_pengecekan',
                    'menunggu_sparepart',
                    'sedang_diperbaiki',
                    'menunggu_verifikasi_selesai',
                ]);
                $this->constrainToResponsibleTechnician($query, $userId);
            } elseif ($request->status === 'perbaikan_ulang') {
                $query->where('status_laporan', 'perbaikan_ulang');
                $this->constrainToResponsibleTechnician($query, $userId);
            }
        }

        $this->prioritizeAssignedLines($query, $myLineIds);

        if ($request->sort === 'terlama') {
            $query->orderBy('updated_at', 'asc');
        } elseif ($request->sort === 'prioritas') {
            $query->orderByRaw(
                "CASE tingkat_urgensi
                    WHEN 'kritis' THEN 1
                    WHEN 'tinggi' THEN 2
                    WHEN 'sedang' THEN 3
                    WHEN 'rendah' THEN 4
                    ELSE 5
                END ASC"
            );
        } else {
            $query->orderByDesc('updated_at');
        }

        $laporan = $query->paginate(12)->withQueryString();

        $gedungs = Gedung::orderBy('nama_gedung')->get();
        $lines = LineProduksi::orderBy('kode_line')->get();

        // Shift saat laporan dibuat, dicocokkan dengan jam pada tanggal lapor.
        $shiftAktif = Shift::where('status_aktif', true)->get();
        $shifts = $laporan->getCollection()->mapWithKeys(fn ($item) => [
            $item->id_laporan_kerusakan => $item->tanggal_lapor
                ? $shiftAktif->first(fn ($shift) => $shift->mencakup($item->tanggal_lapor->format('H:i:s')))
                : null,
        ]);
        $siapDiambil = LaporanKerusakan::siapDiambil()->count();

        return view('teknisi.index', compact(
            'laporan',
            'jumlah',
            'shifts',
            'siapDiambil',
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
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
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
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->with(
                'warning',
                $e->getMessage()
            );
        }
    }
}