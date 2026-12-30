<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\LineProduksi;
use App\Services\DashboardCacheService;
use App\Support\Formatter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CeoLaporanController extends Controller
{
    /** Baris terbanyak di PDF: 300 baris (15 halaman) memakai 94 MB. Selebihnya diarahkan ke Excel. */
    private const MAKS_PDF = 300;

    public function __construct(
        protected DashboardCacheService $cache
    ) {}

    public function index(Request $request)
    {
        $filters = $this->extractFilters($request);
        $query   = $this->buildQuery($filters);

        // Statistik mengikuti filter aktif agar sama dengan daftar yang tampil.
        $statsQuery = $this->buildQuery($filters);

        $stats = [
            'total'   => (clone $statsQuery)->count(),
            'selesai' => (clone $statsQuery)->where('status_laporan', 'selesai')->count(),
            'proses'  => (clone $statsQuery)
                ->whereNotIn('status_laporan', ['selesai', 'ditolak_leader'])
                ->count(),
            'ditolak' => (clone $statsQuery)->where('status_laporan', 'ditolak_leader')->count(),
        ];

        $laporan = $query->latest('tanggal_lapor')
            ->paginate(15)
            ->withQueryString();

        $gedungs = Gedung::orderBy('nama_gedung')->get();
        $lines   = LineProduksi::with('gedung')->orderBy('nama_line_produksi')->get();

        return view('ceo.laporan.index', array_merge($filters, [
            'laporan' => $laporan,
            'stats'   => $stats,
            'jumlah'  => $this->jumlahPerPeriode($filters),
            'gedungs' => $gedungs,
            'lines'   => $lines,
        ]));
    }

    public function history(Request $request)
    {
        // "semua" membedakan pilihan Semua tahun dari filter yang belum diisi.
        $tahun    = $request->input('tahun') ?: now()->year;
        $status   = $request->input('status');
        $bulan    = $request->input('bulan');
        $idGedung = $request->input('id_gedung');
        $idLine   = $request->input('id_line_produksi');
        $search   = trim($request->input('search', ''));

        $query = LaporanKerusakan::with(['user', 'mesin', 'line.gedung', 'verifikasi', 'riwayatPerbaikan'])
            ->whereIn('status_laporan', ['selesai', 'ditolak_leader']);

        if ($tahun !== 'semua') {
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
                  ->orWhere('deskripsi_kerusakan', 'like', "%{$search}%")
                  ->orWhere('produk', 'like', "%{$search}%")
                  ->orWhereHas('mesin', function ($m) use ($search) {
                      $m->where('nama_mesin', 'like', "%{$search}%")
                        ->orWhere('kode_mesin', 'like', "%{$search}%");
                  });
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

        $jumlah = LaporanKerusakan::jumlahPerStatus($query);

        if (in_array($status, ['selesai', 'ditolak_leader'], true)) {
            $query->where('status_laporan', $status);
        }

        $laporan = $query->latest('tanggal_lapor')
            ->paginate(15)
            ->withQueryString();

        $gedungs = Gedung::orderBy('nama_gedung')->get();
        $lines   = LineProduksi::with('gedung')->orderBy('nama_line_produksi')->get();

        $listTahun = LaporanKerusakan::selectRaw(
            DB::connection()->getDriverName() === 'sqlite'
                ? "CAST(strftime('%Y', tanggal_lapor) AS INTEGER) as tahun"
                : 'YEAR(tanggal_lapor) as tahun'
        )
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->toArray();

        if (empty($listTahun)) {
            $listTahun = [now()->year];
        }

        return view('ceo.laporan.history', compact(
            'laporan', 'stats', 'gedungs', 'lines', 'listTahun',
            'tahun', 'bulan', 'idGedung', 'idLine', 'search', 'status', 'jumlah'
        ));
    }

    public function show(LaporanKerusakan $laporan)
    {
        $laporan->load([
            'user',
            'mesin.line.gedung',
            'line.gedung',
            'verifikasi.leader',
            'riwayatPerbaikan.teknisi',
            'pengalihanTeknisi.teknisiBaru',
            'pengalihanTeknisi.leader',
            'teknisiAktif',
            'lampiran.uploader',
        ]);

        return view('ceo.laporan.show', compact('laporan'));
    }

    public function exportExcel(Request $request)
    {
        $filters = $this->extractFilters($request);
        $laporan = $this->buildQuery($filters)
            ->latest('tanggal_lapor')
            ->get();

        $filename = 'laporan-kerusakan-' . now()->format('Ymd-His') . '.xlsx';

        return LaporanExport::buku($laporan, Formatter::angka($laporan->count()) . ' laporan. ' . $this->keteranganFilter($filters))->unduh($filename);
    }

    /** Filter yang sedang dipakai dalam satu baris, untuk kepala Excel dan PDF. */
    private function keteranganFilter(array $filters): string
    {
        $periode = ['hari' => 'Hari ini', 'minggu' => 'Minggu ini', 'bulan' => 'Bulan ini', 'tahun' => 'Tahun ini'][$filters['periode']] ?? 'Semua waktu';
        $isi = array_filter([
            'Periode' => $periode,
            'Gedung' => $filters['idGedung'] ? Gedung::find($filters['idGedung'])?->nama_gedung : null,
            'Line' => $filters['idLine'] ? LineProduksi::find($filters['idLine'])?->nama_line_produksi : null,
            'Status' => $filters['status'] ? config("laporin.report_statuses.{$filters['status']}", $filters['status']) : null,
            'Urgensi' => $filters['urgensi'] ? config("laporin.urgencies.{$filters['urgensi']}", $filters['urgensi']) : null,
            'Pencarian' => $filters['search'],
        ], 'filled');

        return implode(' ', array_map(fn ($nama, $nilai) => "{$nama}: {$nilai}.", array_keys($isi), $isi));
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->extractFilters($request);
        $query = $this->buildQuery($filters);
        $total = (clone $query)->count();
        $laporan = $query->latest('tanggal_lapor')->limit(self::MAKS_PDF)->get();

        $pdf = Pdf::loadView('ceo.laporan.pdf', [
            'laporan'     => $laporan,
            'total'       => $total,
            'keterangan'  => $this->keteranganFilter($filters),
            'perStatus'   => $this->buildQuery($filters)->toBase()->selectRaw('status_laporan, COUNT(*) as jumlah')->groupBy('status_laporan')->pluck('jumlah', 'status_laporan')->all(),
            'perUrgensi'  => $this->buildQuery($filters)->toBase()->selectRaw('tingkat_urgensi, COUNT(*) as jumlah')->groupBy('tingkat_urgensi')->pluck('jumlah', 'tingkat_urgensi')->all(),
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        $pdf->render();
        $kanvas = $pdf->getDomPDF()->getCanvas();
        $huruf = $pdf->getDomPDF()->getFontMetrics()->getFont('Helvetica');
        $kanvas->page_text($kanvas->get_width() - 74, $kanvas->get_height() - 20, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $huruf, 5.7, [0.39, 0.45, 0.55]);

        $filename = 'laporan-kerusakan-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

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

    /** Jumlah laporan untuk setiap tab periode, dengan filter lain tetap berlaku. */
    protected function jumlahPerPeriode(array $filters): array
    {
        $rentang = [
            'hari'   => [now()->startOfDay(), now()->endOfDay()],
            'minggu' => [now()->startOfWeek(), now()->endOfWeek()],
            'bulan'  => [now()->startOfMonth(), now()->endOfMonth()],
            'tahun'  => [now()->startOfYear(), now()->endOfYear()],
        ];

        $query = $this->buildQuery(['periode' => 'all'] + $filters)->toBase()->selectRaw('COUNT(*) as semua');

        foreach ($rentang as $periode => $batas) {
            $query->selectRaw(
                "SUM(CASE WHEN tanggal_lapor BETWEEN ? AND ? THEN 1 ELSE 0 END) as {$periode}",
                array_map(fn ($waktu) => $waktu->toDateTimeString(), $batas)
            );
        }

        $hasil = $query->first();

        return [
            'hari'   => (int) $hasil->hari,
            'minggu' => (int) $hasil->minggu,
            'bulan'  => (int) $hasil->bulan,
            'tahun'  => (int) $hasil->tahun,
            'all'    => (int) $hasil->semua,
        ];
    }

    protected function buildQuery(array $filters)
    {
        $query = LaporanKerusakan::with(['user', 'mesin', 'line.gedung']);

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

        if (!empty($filters['idGedung'])) {
            $query->whereHas('line', fn($q) => $q->where('id_gedung', $filters['idGedung']));
        }

        if (!empty($filters['idLine'])) {
            $query->where('id_line_produksi', $filters['idLine']);
        }

        if (!empty($filters['status'])) {
            $query->where('status_laporan', $filters['status']);
        }

        if (!empty($filters['urgensi'])) {
            $query->where('tingkat_urgensi', $filters['urgensi']);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nomor_tiket', 'like', "%{$search}%")
                  ->orWhere('deskripsi_kerusakan', 'like', "%{$search}%")
                  ->orWhere('produk', 'like', "%{$search}%")
                  ->orWhereHas('mesin', function ($m) use ($search) {
                      $m->where('nama_mesin', 'like', "%{$search}%")
                        ->orWhere('kode_mesin', 'like', "%{$search}%");
                  });
            });
        }

        return $query;
    }
}