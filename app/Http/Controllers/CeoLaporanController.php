<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\LineProduksi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class CeoLaporanController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Index — Laporan & Analitik
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $filters = $this->extractFilters($request);
        $query   = $this->buildQuery($filters);

        // STATISTIK
        $stats = [
            'total'   => (clone $query)->count(),
            'selesai' => (clone $query)->where('status_laporan', 'selesai')->count(),
            'proses'  => (clone $query)->whereNotIn('status_laporan', ['selesai', 'ditolak_leader'])->count(),
            'ditolak' => (clone $query)->where('status_laporan', 'ditolak_leader')->count(),
        ];

        $laporan = $query->latest('tanggal_lapor')
            ->paginate(15)
            ->withQueryString();

        $gedungs = Gedung::orderBy('nama_gedung')->get();
        $lines   = LineProduksi::with('gedung')->orderBy('nama_line_produksi')->get();

        return view('ceo.laporan.index', array_merge($filters, [
            'laporan' => $laporan,
            'stats'   => $stats,
            'gedungs' => $gedungs,
            'lines'   => $lines,
        ]));
    }

    /*
    |--------------------------------------------------------------------------
    | History — Riwayat Laporan (Arsip)
    |--------------------------------------------------------------------------
    */

    public function history(Request $request)
    {
        $tahun    = $request->input('tahun', now()->year);
        $bulan    = $request->input('bulan');
        $idGedung = $request->input('id_gedung');
        $idLine   = $request->input('id_line_produksi');
        $search   = trim($request->input('search', ''));

        $query = LaporanKerusakan::with(['user', 'mesin', 'line.gedung', 'verifikasi', 'riwayatPerbaikan'])
            ->whereIn('status_laporan', ['selesai', 'ditolak_leader']);

        if (!empty($tahun)) {
            $query->whereYear('tanggal_lapor', $tahun);
        }
        if (!empty($bulan)) {
            $query->whereMonth('tanggal_lapor', $bulan);
        }
        if (!empty($idGedung)) {
            $query->whereHas('line', fn($q) => $q->where('id_gedung', $idGedung));
        }
        if (!empty($idLine)) {
            $query->where('id_line_produksi', $idLine);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_tiket', 'like', "%{$search}%")
                  ->orWhere('deskripsi_kerusakan', 'like', "%{$search}%");
            });
        }

        $stats = [
            'total_selesai' => (clone $query)->where('status_laporan', 'selesai')->count(),
            'bulan_ini'     => (clone $query)
                ->where('status_laporan', 'selesai')
                ->whereMonth('tanggal_lapor', now()->month)
                ->whereYear('tanggal_lapor', now()->year)
                ->count(),
            'tahun_ini'     => (clone $query)
                ->where('status_laporan', 'selesai')
                ->whereYear('tanggal_lapor', now()->year)
                ->count(),
            'total_ditolak' => (clone $query)->where('status_laporan', 'ditolak_leader')->count(),
        ];

        $laporan = $query->latest('tanggal_lapor')
            ->paginate(15)
            ->withQueryString();

        $gedungs = Gedung::orderBy('nama_gedung')->get();
        $lines   = LineProduksi::with('gedung')->orderBy('nama_line_produksi')->get();

        $listTahun = LaporanKerusakan::selectRaw('YEAR(tanggal_lapor) as tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->toArray();

        if (empty($listTahun)) {
            $listTahun = [now()->year];
        }

        return view('ceo.laporan.history', compact(
            'laporan',
            'stats',
            'gedungs',
            'lines',
            'listTahun',
            'tahun',
            'bulan',
            'idGedung',
            'idLine',
            'search'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Show — Detail Laporan (Read-only)
    |--------------------------------------------------------------------------
    */

    public function show(LaporanKerusakan $laporan)
    {
        $laporan->load([
            'user',
            'mesin.line.gedung',
            'line.gedung',
            'verifikasi.leader',
            'riwayatPerbaikan.teknisi',
            'lampiran.uploader',
        ]);

        return view('ceo.laporan.show', compact('laporan'));
    }

    /*
    |--------------------------------------------------------------------------
    | Export — Excel
    |--------------------------------------------------------------------------
    */

    public function exportExcel(Request $request)
    {
        $filters = $this->extractFilters($request);
        $laporan = $this->buildQuery($filters)
            ->latest('tanggal_lapor')
            ->get();

        $filename = 'laporan-kerusakan-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new LaporanExport($laporan), $filename);
    }

    /*
    |--------------------------------------------------------------------------
    | Export — PDF
    |--------------------------------------------------------------------------
    */

    public function exportPdf(Request $request)
    {
        $filters = $this->extractFilters($request);
        $laporan = $this->buildQuery($filters)
            ->latest('tanggal_lapor')
            ->get();

        $pdf = Pdf::loadView('ceo.laporan.pdf', [
            'laporan'     => $laporan,
            'filters'     => $filters,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        $filename = 'laporan-kerusakan-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper: extract filter dari request (biar konsisten antara index & export)
    |--------------------------------------------------------------------------
    */

    protected function extractFilters(Request $request): array
    {
        return [
            'periode'  => $request->input('periode', 'bulan'),
            'idGedung' => $request->input('id_gedung'),
            'idLine'   => $request->input('id_line_produksi'),
            'status'   => $request->input('status'),
            'urgensi'  => $request->input('urgensi'),
            'search'   => trim($request->input('search', '')),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Helper: build query berdasarkan filter
    |--------------------------------------------------------------------------
    */

    protected function buildQuery(array $filters)
    {
        $query = LaporanKerusakan::with(['user', 'mesin', 'line.gedung']);

        // PERIODE
        switch ($filters['periode']) {
            case 'hari':
                $query->whereDate('tanggal_lapor', today());
                break;
            case 'minggu':
                $query->whereBetween('tanggal_lapor', [
                    now()->startOfWeek(),
                    now()->endOfWeek(),
                ]);
                break;
            case 'bulan':
                $query->whereMonth('tanggal_lapor', now()->month)
                      ->whereYear('tanggal_lapor', now()->year);
                break;
            case 'tahun':
                $query->whereYear('tanggal_lapor', now()->year);
                break;
            case 'all':
            default:
                break;
        }

        // GEDUNG
        if (!empty($filters['idGedung'])) {
            $query->whereHas('line', fn($q) => $q->where('id_gedung', $filters['idGedung']));
        }

        // LINE
        if (!empty($filters['idLine'])) {
            $query->where('id_line_produksi', $filters['idLine']);
        }

        // STATUS
        if (!empty($filters['status'])) {
            $query->where('status_laporan', $filters['status']);
        }

        // URGENSI
        if (!empty($filters['urgensi'])) {
            $query->where('tingkat_urgensi', $filters['urgensi']);
        }

        // SEARCH
        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nomor_tiket', 'like', "%{$search}%")
                  ->orWhere('deskripsi_kerusakan', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}