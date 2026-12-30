<?php

namespace App\Http\Controllers;

use App\Models\DataMesinPerJam;
use App\Models\LineProduksi;
use App\Models\RekapProduksi;
use App\Support\AuditLogger;
use App\Support\BukuExcel;
use App\Support\Formatter;
use App\Support\GayaDokumen;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeaderProduksiController extends Controller
{
    /** Batas rentang agar grafik harian tetap terbaca. */
    private const MAKS_HARI = 92;

    /**
     * Rekap hasil produksi pada line penempatan aktif Leader: isian operator ditambah data import
     * untuk mesin dan tanggal yang belum diisi operator.
     */
    public function index(Request $request)
    {
        ['dari' => $dari, 'sampai' => $sampai, 'data' => $data, 'rekap' => $rekap] = $saringan = $this->saringan($request);

        $rincian = $this->rincian($data, $rekap);

        return view('leader.produksi.index', [
            ...Arr::except($saringan, ['data', 'rekap']),
            'maksHari' => self::MAKS_HARI,
            'ringkasan' => $this->ringkasan($rincian),
            'tren' => $this->tren($data, $rekap, $dari, $sampai),
            'impor' => $this->ringkasan(array_filter($rincian, fn ($b) => $b['impor'])) + ['hari' => (clone $rekap)->distinct()->count('tanggal')],
            'rincian' => $rincian,
            'perMesin' => $this->perMesin($rincian),
        ]);
    }

    /** Excel dengan periode dan line yang sama seperti di halaman. */
    public function export(Request $request)
    {
        $bagian = $request->validate(['bagian' => ['nullable', Rule::in(['semua', 'waktu', 'mesin', 'operator'])]])['bagian'] ?? 'semua';

        ['dari' => $dari, 'sampai' => $sampai, 'perHari' => $perHari, 'lineDipilih' => $line, 'data' => $data, 'rekap' => $rekap] = $this->saringan($request);

        $rincian = $this->rincian($data, $rekap);

        if ($rincian === []) {
            return redirect()
                ->route('leader.produksi.index', array_filter($request->only(['dari', 'sampai', 'line']), 'filled'))
                ->with('warning', 'Tidak ada data produksi pada periode ini untuk diunduh.');
        }

        $buku = new BukuExcel();
        $rasio = fn (int $reject, int $produksi) => $produksi > 0 ? round($reject / $produksi, 6) : 0.0;
        $total = $this->ringkasan($rincian);
        $rasioTotal = $rasio($total['reject'], $total['produksi']);
        $periodeTeks = Formatter::hari($dari) . ($perHari ? ' sampai ' . Formatter::hari($sampai) : '');
        $lineTeks = $line ? LineProduksi::find($line)?->nama_line_produksi : null;
        $gaya = fn (string $judul, array $baris) => [
            'judul' => $judul,
            'keterangan' => "Periode: {$periodeTeks}." . ($lineTeks ? " Line: {$lineTeks}." : ''),
            'warna' => ['Reject Rate' => GayaDokumen::rejectRate()],
            'total' => $baris,
        ];

        if (in_array($bagian, ['semua', 'waktu'], true)) {
            $tren = $this->tren($data, $rekap, $dari, $sampai);

            // Data import tidak punya jam, tetapi totalnya tetap harus sama dengan lembar lain.
            if (!$perHari && ($impor = $this->ringkasan(array_filter($rincian, fn ($b) => $b['impor'])))['produksi'] > 0) {
                $tren['labels'][] = 'Data import';
                $tren['baik'][] = $impor['baik'];
                $tren['reject'][] = $impor['reject'];
            }

            $lembar = $buku->lembar(
                $perHari ? 'Per hari' : 'Per jam',
                [$perHari ? 'Tanggal' : 'Jam', 'Produksi', 'Hasil Baik', 'Reject', 'Reject Rate'],
                array_map(fn ($i, $baik, $reject) => [
                    $perHari ? $dari->addDays($i) : $tren['labels'][$i],
                    $baik + $reject,
                    $baik,
                    $reject,
                    $rasio($reject, $baik + $reject),
                ], array_keys($tren['baik']), $tren['baik'], $tren['reject']),
                $gaya($perHari ? 'Hasil Produksi per Hari' : 'Hasil Produksi per Jam', ['Total', $total['produksi'], $total['baik'], $total['reject'], $rasioTotal])
            );
            $buku->grafik($lembar, 'Hasil baik dan reject', 5, count($tren['baik']), [3 => '10B981', 4 => 'EF4444']);
        }

        if (in_array($bagian, ['semua', 'mesin'], true)) {
            $buku->lembar(
                'Per mesin',
                ['Kode Mesin', 'Nama Mesin', 'Line', 'Produksi', 'Hasil Baik', 'Reject', 'Reject Rate'],
                array_map(fn ($m) => [
                    $m['kode_mesin'], $m['mesin'], $m['line'], $m['produksi'], $m['produksi'] - $m['reject'], $m['reject'],
                    $rasio($m['reject'], $m['produksi']),
                ], $this->perMesin($rincian)),
                $gaya('Hasil Produksi per Mesin', ['Total', null, null, $total['produksi'], $total['baik'], $total['reject'], $rasioTotal])
            );
        }

        if (in_array($bagian, ['semua', 'operator'], true)) {
            $buku->lembar(
                'Mesin dan operator',
                ['Kode Mesin', 'Nama Mesin', 'Line', 'Operator', 'Jam Terisi', 'Produksi', 'Reject', 'Reject Rate'],
                array_map(fn ($b) => [
                    $b['kode_mesin'], $b['mesin'], $b['line'], $b['impor'] ? 'Data import' : $b['operator'], $b['jam_terisi'], $b['produksi'], $b['reject'],
                    $rasio($b['reject'], $b['produksi']),
                ], $rincian),
                $gaya('Hasil Produksi per Mesin dan Operator', ['Total', null, null, null, null, $total['produksi'], $total['reject'], $rasioTotal])
            );
        }

        AuditLogger::record(
            action: 'EXPORT',
            module: 'DATA_MESIN',
            description: 'Mengekspor hasil produksi ke Excel.',
            subjectType: 'data_mesin_per_jam',
            metadata: [
                'format' => 'xlsx',
                'bagian' => $bagian,
                'filter' => ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(), 'line' => $line],
            ],
        );

        $periode = $dari->toDateString() . ($perHari ? '-sampai-' . $sampai->toDateString() : '');

        return $buku->unduh("hasil-produksi-{$periode}.xlsx");
    }

    /** Tingkat reject rate: angka yang tampil (satu desimal) menentukan labelnya. */
    public static function tingkat(float $rate): string
    {
        $rate = round($rate, 1);

        return match (true) {
            $rate > 5 => 'tinggi',
            $rate >= 2 => 'pantau',
            default => 'aman',
        };
    }

    /** Periode, line, dan query data yang boleh dilihat Leader ini. */
    private function saringan(Request $request): array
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

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'perHari' => !$dari->isSameDay($sampai),
            'lines' => $lines,
            'lineDipilih' => $lineDipilih,
            'data' => DataMesinPerJam::query()
                ->whereIn('id_line_produksi', $lineIds)
                ->whereDate('tanggal', '>=', $dari->toDateString())
                ->whereDate('tanggal', '<=', $sampai->toDateString()),
            'rekap' => RekapProduksi::dihitung()
                ->whereIn('id_line_produksi', $lineIds)
                ->whereDate('tanggal', '>=', $dari->toDateString())
                ->whereDate('tanggal', '<=', $sampai->toDateString()),
        ];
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

    private function ringkasan(array $rincian): array
    {
        $produksi = array_sum(array_column($rincian, 'produksi'));
        $reject = array_sum(array_column($rincian, 'reject'));

        return [
            'produksi' => $produksi,
            'baik' => $produksi - $reject,
            'reject' => $reject,
            'reject_rate' => $this->rejectRate($produksi, $reject),
        ];
    }

    private function tren(Builder $data, Builder $rekap, CarbonImmutable $dari, CarbonImmutable $sampai): array
    {
        return $dari->isSameDay($sampai)
            ? $this->trenPerJam($data)
            : $this->trenHarian($data, $rekap, $dari, $sampai);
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
        Builder $rekap,
        CarbonImmutable $dari,
        CarbonImmutable $sampai
    ): array {
        $perTanggal = fn (Builder $query) => (clone $query)
            ->selectRaw('tanggal, SUM(jumlah_produksi) AS produksi, SUM(jumlah_reject) AS reject')
            ->groupBy('tanggal')
            ->get()
            ->keyBy(fn ($b) => $b->tanggal->toDateString());

        [$operator, $impor] = [$perTanggal($data), $perTanggal($rekap)];

        $tren = ['labels' => [], 'baik' => [], 'reject' => []];

        // Hari tanpa input tetap ditampilkan agar jedanya terlihat.
        for ($hari = $dari; $hari->lessThanOrEqualTo($sampai); $hari = $hari->addDay()) {
            [$a, $b] = [$operator->get($hari->toDateString()), $impor->get($hari->toDateString())];
            $reject = (int) $a?->reject + (int) $b?->reject;

            $tren['labels'][] = $hari->translatedFormat('d M');
            $tren['baik'][] = (int) $a?->produksi + (int) $b?->produksi - $reject;
            $tren['reject'][] = $reject;
        }

        return $tren;
    }

    /**
     * Total per pasangan mesin dan operator, lalu data import per mesin.
     */
    private function rincian(Builder $data, Builder $rekap): array
    {
        $operator = (clone $data)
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
            ->get();

        $impor = (clone $rekap)
            ->selectRaw(
                'id_mesin, id_line_produksi, COUNT(DISTINCT tanggal) AS hari_impor, '
                . 'SUM(jumlah_produksi) AS produksi, SUM(jumlah_reject) AS reject'
            )
            ->with(['mesin' => fn ($q) => $q->withTrashed(), 'line'])
            ->groupBy('id_mesin', 'id_line_produksi')
            ->get();

        return $operator->concat($impor)
            ->sortByDesc(fn ($b) => (int) $b->produksi)
            ->values()
            ->map(fn ($b) => [
                'id_mesin' => $b->id_mesin,
                'mesin' => $b->mesin?->nama_mesin ?? '-',
                'kode_mesin' => $b->mesin?->kode_mesin ?? '-',
                'line' => $b->line?->nama_line_produksi ?? '-',
                'impor' => $b instanceof RekapProduksi,
                'operator' => $b instanceof RekapProduksi ? null : ($b->user?->nama_user ?? '-'),
                'jam_terisi' => $b instanceof RekapProduksi ? null : (int) $b->jam_terisi,
                'hari_impor' => (int) $b->hari_impor,
                'produksi' => (int) $b->produksi,
                'reject' => (int) $b->reject,
                'reject_rate' => $this->rejectRate((int) $b->produksi, (int) $b->reject),
            ])
            ->all();
    }

    /** Total per mesin, dari produksi terbanyak. */
    private function perMesin(array $rincian): array
    {
        return collect($rincian)
            ->groupBy('id_mesin')
            ->map(function ($baris, $id) {
                $produksi = $baris->sum('produksi');
                $reject = $baris->sum('reject');

                return [
                    'id_mesin' => $id,
                    'mesin' => $baris[0]['mesin'],
                    'kode_mesin' => $baris[0]['kode_mesin'],
                    // Mesin yang pernah dipindah bisa punya data di lebih dari satu line.
                    'line' => $baris->pluck('line')->unique()->implode(', '),
                    'impor' => $baris->contains('impor', true),
                    'produksi' => $produksi,
                    'reject' => $reject,
                    'reject_rate' => $this->rejectRate($produksi, $reject),
                ];
            })
            ->sortByDesc('produksi')
            ->values()
            ->all();
    }

    private function rejectRate(int $produksi, int $reject): float
    {
        return $produksi > 0
            ? round(($reject / $produksi) * 100, 2)
            : 0.0;
    }
}
