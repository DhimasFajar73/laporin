<?php

namespace App\Services;

use App\Models\LaporanKerusakan;
use App\Models\SesiShiftOperator;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Data tambahan untuk kartu dashboard. Semua method hanya membaca data.
 */
class DashboardInsightService
{
    private const URGENCY_ORDER = "CASE LOWER(tingkat_urgensi)
        WHEN 'kritis' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END ASC";

    private const PROSES = [
        'diambil_teknisi', 'dalam_pengecekan', 'menunggu_sparepart',
        'sedang_diperbaiki', 'selesai_perbaikan', 'perbaikan_ulang',
    ];

    public function __construct(private readonly OperatorShiftService $shifts) {}

    /**
     * Ringkasan laporan yang tidak bergantung pada filter tanggal.
     * `aktif`, `aktif_kritis`, dan `proses` adalah kondisi saat ini;
     * `bulan` memuat laporan yang masuk bulan ini, dipecah per tahap.
     */
    public function reportSummary(Builder $reportBase): array
    {
        $rows = (clone $reportBase)
            ->toBase()
            ->select('status_laporan')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN LOWER(tingkat_urgensi) = 'kritis' THEN 1 ELSE 0 END) as kritis")
            ->selectRaw(
                'SUM(CASE WHEN tanggal_lapor >= ? AND tanggal_lapor < ? THEN 1 ELSE 0 END) as bulan_ini',
                [now()->startOfMonth()->toDateTimeString(), now()->startOfMonth()->addMonth()->toDateTimeString()]
            )
            ->groupBy('status_laporan')
            ->get();

        $aktif = $rows->whereNotIn('status_laporan', ['selesai', 'ditolak_leader']);
        $bulan = fn (Collection $items) => (int) $items->sum('bulan_ini');

        return [
            'aktif' => (int) $aktif->sum('total'),
            'aktif_kritis' => (int) $aktif->sum('kritis'),
            'proses' => (int) $aktif->whereIn('status_laporan', self::PROSES)->sum('total'),
            'bulan' => [
                'total' => $bulan($rows),
                'menunggu' => $bulan($aktif->whereNotIn('status_laporan', self::PROSES)),
                'proses' => $bulan($aktif->whereIn('status_laporan', self::PROSES)),
                'ditolak' => $bulan($rows->where('status_laporan', 'ditolak_leader')),
                'selesai' => $bulan($rows->where('status_laporan', 'selesai')),
            ],
        ];
    }

    /** Antrean yang bisa diambil teknisi; line penempatannya didahulukan. */
    public function technicianQueue(User $user, int $limit = 5): object
    {
        $lineIds = $user->accessibleTeknisiLineIds();
        $items = $this->withRelations(LaporanKerusakan::query()->siapDiambil());

        if ($lineIds !== []) {
            $marks = implode(', ', array_fill(0, count($lineIds), '?'));
            $items->orderByRaw("CASE WHEN id_line_produksi IN ({$marks}) THEN 0 ELSE 1 END ASC", $lineIds);
        }

        return $this->queue(
            LaporanKerusakan::query()->siapDiambil(),
            $items->orderByRaw(self::URGENCY_ORDER)->orderBy('updated_at')->limit($limit)->get()
        );
    }

    /** Laporan yang menunggu keputusan Leader ini; daftar hanya urgensi kritis dan tinggi. */
    public function verificationQueue(User $user, int $limit = 5): object
    {
        $query = LaporanKerusakan::query()->menungguVerifikasiOleh($user);

        return $this->queue(
            $query,
            $this->withRelations(clone $query)
                ->whereIn('tingkat_urgensi', ['kritis', 'tinggi'])
                ->orderByRaw(self::URGENCY_ORDER)
                ->orderBy('updated_at')
                ->limit($limit)
                ->get()
        );
    }

    /**
     * Keadaan shift Operator untuk kartu utama. Berbeda dengan
     * OperatorShiftService::activeSession(), method ini tidak menutup sesi
     * yang kedaluwarsa karena dashboard tidak boleh mengubah data.
     */
    public function operatorShift(User $user): array
    {
        $now = $this->shifts->now();

        $sesi = SesiShiftOperator::query()
            ->with('shift')
            ->milik($user->id_user)
            ->aktif()
            ->where('batas_check_out_at', '>', $now)
            ->latest('check_in_at')
            ->first();

        if ($sesi) {
            $selesai = $sesi->shift_selesai_at;

            return [
                'state' => $selesai->greaterThan($now) ? 'aktif' : 'lewat',
                'shift' => $sesi->shift?->nama_shift ?? '-',
                'mulai' => $sesi->shift_mulai_at,
                'selesai' => $selesai,
                'sisa_menit' => max(0, (int) ceil($now->diffInSeconds($selesai, false) / 60)),
            ];
        }

        $jadwal = $this->shifts->checkInSchedule($user);

        if ($jadwal && !$this->shifts->sessionForSchedule($user, $jadwal)) {
            return $this->scheduleState('buka', $jadwal);
        }

        $jadwal = $this->nextSchedule($user, $now);

        return $jadwal ? $this->scheduleState('jadwal', $jadwal) : ['state' => 'kosong'];
    }

    /** Shift terdekat yang belum dimulai dan belum pernah dibuka sesinya. */
    private function nextSchedule(User $user, CarbonInterface $now): ?array
    {
        $at = $now;

        for ($i = 0; $i < 3; $i++) {
            $jadwal = $this->shifts->upcomingSchedule($user, $at);

            if (!$jadwal) {
                return null;
            }

            if ($jadwal['shift_mulai_at']->greaterThan($now) && !$this->shifts->sessionForSchedule($user, $jadwal)) {
                return $jadwal;
            }

            $at = $jadwal['batas_check_out_at']->addSecond();
        }

        return null;
    }

    private function scheduleState(string $state, array $jadwal): array
    {
        return [
            'state' => $state,
            'shift' => $jadwal['shift']->nama_shift,
            'mulai' => $jadwal['shift_mulai_at'],
            'selesai' => $jadwal['shift_selesai_at'],
            'ditutup' => $jadwal['check_in_ditutup_at'],
        ];
    }

    private function withRelations(Builder $query): Builder
    {
        return $query->with(['mesin', 'line']);
    }

    private function queue(Builder $query, Collection $items): object
    {
        return (object) [
            'total' => (clone $query)->count(),
            'kritis' => (clone $query)->where('tingkat_urgensi', 'kritis')->count(),
            'items' => $items,
        ];
    }
}
