<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Models\LaporanKerusakan;
use App\Models\Mesin;
use App\Support\DaftarLaporan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class RiwayatKerusakanMesinController extends Controller
{
    private const PERIODE = [
        7 => '7 hari',
        30 => '30 hari',
        90 => '3 bulan',
        365 => '1 tahun',
    ];

    private const PERIODE_BAWAAN = 30;

    /**
     * Mesin yang rusak dalam periode, dari yang paling sering.
     */
    public function index(Request $request)
    {
        $periode = $this->periode($request);
        $search = trim((string) $request->input('search', ''));
        $gedungId = $request->filled('gedung') ? $request->integer('gedung') : null;

        $dalamPeriode = $this->dalamPeriode($periode);

        $saringan = Mesin::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($m) => $m
                ->where('kode_mesin', 'like', "%{$search}%")
                ->orWhere('nama_mesin', 'like', "%{$search}%")))
            ->when($gedungId !== null, fn ($q) => $q
                ->whereHas('line', fn ($l) => $l->where('id_gedung', $gedungId)));

        $laporan = LaporanKerusakan::query()
            ->tap($dalamPeriode)
            ->whereIn('id_mesin', (clone $saringan)->select('id_mesin'));

        $ringkasan = [
            'kerusakan' => (clone $laporan)->count(),
            'mesin' => (clone $laporan)->distinct()->count('id_mesin'),
            'belum_selesai' => (clone $laporan)->masihBerjalan()->count(),
        ];

        $mesin = $saringan
            ->whereHas('laporan', $dalamPeriode)
            ->with('line.gedung')
            ->withCount(['laporan as jumlah_kerusakan' => $dalamPeriode])
            ->withMax(['laporan as terakhir_rusak' => $dalamPeriode], 'tanggal_lapor')
            ->withCasts(['terakhir_rusak' => 'datetime'])
            ->orderByDesc('jumlah_kerusakan')
            ->orderByDesc('terakhir_rusak')
            ->paginate(12)
            ->withQueryString();

        return view('mesin.riwayat.index', [
            'mesin' => $mesin,
            'ringkasan' => $ringkasan,
            'periode' => $periode,
            'tabPeriode' => DaftarLaporan::periode($periode, self::PERIODE, self::PERIODE_BAWAAN),
            'gedungs' => Gedung::orderBy('nama_gedung')->get(),
        ]);
    }

    /**
     * Daftar kerusakan satu mesin dalam periode.
     */
    public function show(Request $request, Mesin $mesin)
    {
        $periode = $this->periode($request);

        $laporan = $mesin->laporan()
            ->tap($this->dalamPeriode($periode))
            ->with([
                'riwayatPerbaikan' => fn ($q) => $q->orderBy('id_riwayat'),
                'riwayatPerbaikan.teknisi' => fn ($q) => $q->withTrashed(),
            ])
            ->orderByDesc('tanggal_lapor')
            ->paginate(10)
            ->withQueryString();

        return view('mesin.riwayat.show', [
            'mesin' => $mesin->load('line.gedung'),
            'laporan' => $laporan,
            'periode' => $periode,
            'pilihanPeriode' => self::PERIODE,
        ]);
    }

    private function periode(Request $request): int
    {
        $periode = $request->integer('periode');

        return array_key_exists($periode, self::PERIODE) ? $periode : self::PERIODE_BAWAAN;
    }

    /**
     * Laporan yang ditolak Leader tidak dihitung sebagai kerusakan.
     */
    private function dalamPeriode(int $hari): \Closure
    {
        $mulai = CarbonImmutable::today()->subDays($hari - 1);

        return function ($query) use ($mulai) {
            $query->where('tanggal_lapor', '>=', $mulai)
                ->where('status_laporan', '!=', 'ditolak_leader');
        };
    }
}
