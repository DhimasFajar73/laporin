<?php

namespace App\Http\Controllers;

use App\Models\DataMesinPerJam;
use App\Models\LineProduksi;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LeaderProduksiController extends Controller
{
    /** Batas rentang agar grafik harian tetap terbaca. */
    private const MAKS_HARI = 92;

    /**
     * Rekap hasil produksi pada line penempatan aktif Leader.
     */
    public function index(Request $request)
    {
        [$dari, $sampai] = $this->rentang($request);

        $lineIds = $request->user()->accessibleLeaderLineIds();

        $lines = LineProduksi::whereIn('id_line_produksi', $lineIds)
            ->orderBy('kode_line')
            ->get();

        $lineDipilih = $request->filled('line') ? $request->integer('line') : null;

        if ($lineDipilih !== null) {
            abort_unless(
                in_array($lineDipilih, $lineIds, true),
                403,
                'Line ini bukan line penempatan Anda.'
            );

            $lineIds = [$lineDipilih];
        }

        $data = DataMesinPerJam::query()
            ->whereIn('id_line_produksi', $lineIds)
            ->whereDate('tanggal', '>=', $dari->toDateString())
            ->whereDate('tanggal', '<=', $sampai->toDateString());

        $perHari = !$dari->isSameDay($sampai);

        $rincian = $this->rincian($data);

        return view('leader.produksi.index', [
            'dari' => $dari,
            'sampai' => $sampai,
            'lines' => $lines,
            'lineDipilih' => $lineDipilih,
            'perHari' => $perHari,
            'ringkasan' => $this->ringkasan($data),
            'tren' => $perHari
                ? $this->trenHarian($data, $dari, $sampai)
                : $this->trenPerJam($data),
            'rincian' => $rincian,
            'perMesin' => $this->perMesin($rincian),
        ]);
    }

    private function rentang(Request $request): array
    {
        $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'line' => ['nullable', 'integer'],
        ]);

        $hariIni = CarbonImmutable::today();

        $sampai = $request->filled('sampai')
            ? CarbonImmutable::parse($request->input('sampai'))
            : null;

        $dari = $request->filled('dari')
            ? CarbonImmutable::parse($request->input('dari'))
            : ($sampai ?? $hariIni);

        $sampai ??= $dari->greaterThan($hariIni) ? $dari : $hariIni;

        if ($sampai->lessThan($dari)) {
            throw ValidationException::withMessages([
                'sampai' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            ])->redirectTo(route('leader.produksi.index'));
        }

        if ($dari->diffInDays($sampai) >= self::MAKS_HARI) {
            throw ValidationException::withMessages([
                'sampai' => 'Rentang tanggal maksimal ' . self::MAKS_HARI . ' hari.',
            ])->redirectTo(route('leader.produksi.index'));
        }

        return [$dari, $sampai];
    }

    private function ringkasan(Builder $data): array
    {
        $produksi = (int) (clone $data)->sum('jumlah_produksi');

        $reject = (int) (clone $data)->sum('jumlah_reject');

        return [
            'produksi' => $produksi,
            'baik' => $produksi - $reject,
            'reject' => $reject,
            'reject_rate' => $this->rejectRate($produksi, $reject),
        ];
    }

    private function trenPerJam(Builder $data): array
    {
        $baris = (clone $data)
            ->selectRaw('slot_mulai_at, SUM(jumlah_produksi) AS produksi, SUM(jumlah_reject) AS reject')
            ->groupBy('slot_mulai_at')
            ->orderBy('slot_mulai_at')
            ->get();

        return [
            'labels' => $baris->map(fn ($b) => $b->slot_mulai_at->format('H:i'))->all(),
            'baik' => $baris->map(fn ($b) => (int) $b->produksi - (int) $b->reject)->all(),
            'reject' => $baris->map(fn ($b) => (int) $b->reject)->all(),
        ];
    }

    private function trenHarian(
        Builder $data,
        CarbonImmutable $dari,
        CarbonImmutable $sampai
    ): array {
        $baris = (clone $data)
            ->selectRaw('tanggal, SUM(jumlah_produksi) AS produksi, SUM(jumlah_reject) AS reject')
            ->groupBy('tanggal')
            ->get()
            ->keyBy(fn ($b) => $b->tanggal->toDateString());

        $tren = ['labels' => [], 'baik' => [], 'reject' => []];

        // Hari tanpa input tetap ditampilkan agar jedanya terlihat.
        for ($hari = $dari; $hari->lessThanOrEqualTo($sampai); $hari = $hari->addDay()) {
            $b = $baris->get($hari->toDateString());

            $tren['labels'][] = $hari->translatedFormat('d M');
            $tren['baik'][] = (int) ($b?->produksi) - (int) ($b?->reject);
            $tren['reject'][] = (int) ($b?->reject);
        }

        return $tren;
    }

    /**
     * Total per pasangan mesin dan operator.
     */
    private function rincian(Builder $data): array
    {
        return (clone $data)
            ->selectRaw(
                'id_mesin, id_user, id_line_produksi, COUNT(*) AS jam_terisi, '
                . 'SUM(jumlah_produksi) AS produksi, SUM(jumlah_reject) AS reject'
            )
            // Mesin/operator yang sudah diarsipkan tetap punya riwayat produksi.
            ->with([
                'mesin' => fn ($q) => $q->withTrashed(),
                'user' => fn ($q) => $q->withTrashed(),
                'line',
            ])
            ->groupBy('id_mesin', 'id_user', 'id_line_produksi')
            ->orderByDesc('produksi')
            ->get()
            ->map(fn ($b) => [
                'id_mesin' => $b->id_mesin,
                'mesin' => $b->mesin?->nama_mesin ?? '-',
                'kode_mesin' => $b->mesin?->kode_mesin ?? '-',
                'line' => $b->line?->nama_line_produksi ?? '-',
                'operator' => $b->user?->nama_user ?? '-',
                'jam_terisi' => (int) $b->jam_terisi,
                'produksi' => (int) $b->produksi,
                'reject' => (int) $b->reject,
                'reject_rate' => $this->rejectRate((int) $b->produksi, (int) $b->reject),
            ])
            ->all();
    }

    private function perMesin(array $rincian): array
    {
        $mesin = collect($rincian)
            ->groupBy('id_mesin')
            ->map(fn ($baris) => [
                // Chart.js menampilkan array sebagai label multi-baris.
                'label' => [...explode("\n", wordwrap($baris[0]['mesin'], 18)), $baris[0]['kode_mesin']],
                'baik' => $baris->sum('produksi') - $baris->sum('reject'),
                'reject' => $baris->sum('reject'),
            ])
            ->sortByDesc(fn ($m) => $m['baik'] + $m['reject'])
            ->values();

        return [
            'labels' => $mesin->pluck('label')->all(),
            'baik' => $mesin->pluck('baik')->all(),
            'reject' => $mesin->pluck('reject')->all(),
        ];
    }

    private function rejectRate(int $produksi, int $reject): float
    {
        return $produksi > 0
            ? round(($reject / $produksi) * 100, 2)
            : 0.0;
    }
}
