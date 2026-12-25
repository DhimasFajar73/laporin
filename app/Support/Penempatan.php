<?php

namespace App\Support;

use App\Models\DataEntryLine;
use App\Models\LeaderLine;
use App\Models\MaintenanceSupportLine;
use App\Models\OperatorLine;
use App\Models\Role;
use App\Models\TeknisiLine;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Penempatan user di line produksi. Tiap jenis role memakai tabel sendiri.
 */
class Penempatan
{
    /** jenis => [relasi di User, model, tabel] */
    private const JENIS = [
        'leader' => ['leaderLines', LeaderLine::class, 'leader_lines'],
        'teknisi' => ['teknisiLines', TeknisiLine::class, 'teknisi_lines'],
        'ms' => ['maintenanceSupportLines', MaintenanceSupportLine::class, 'maintenance_support_lines'],
        'operator' => ['operatorLines', OperatorLine::class, 'operator_lines'],
        'data_entry' => ['dataEntryLines', DataEntryLine::class, 'data_entry_lines'],
    ];

    private const SEBUTAN = [
        'leader' => 'Leader',
        'teknisi' => 'Teknisi',
        'ms' => 'Maintenance Support',
        'operator' => 'Operator',
        'data_entry' => 'Data Entry',
    ];

    /** Dicari di nama role lebih dulu, baru di hak aksesnya. */
    private const KATA_NAMA = [
        'leader' => 'leader',
        'teknisi' => 'teknisi',
        'maintenance' => 'ms',
        'operator' => 'operator',
        'data entry' => 'data_entry',
        'data_entry' => 'data_entry',
    ];

    private const HAK_AKSES = [
        'leader_area' => 'leader',
        'leader' => 'leader',
        'teknisi' => 'teknisi',
        'maintenance_support' => 'ms',
        'operator' => 'operator',
        'data_entry' => 'data_entry',
    ];

    /** null bila role tidak memerlukan penempatan, misalnya CEO. */
    public static function jenis(?Role $role): ?string
    {
        if (!$role) {
            return null;
        }

        $nama = mb_strtolower(trim((string) $role->nama_role));

        foreach (self::KATA_NAMA as $kata => $jenis) {
            if (str_contains($nama, $kata)) {
                return $jenis;
            }
        }

        $token = array_map(fn ($t) => mb_strtolower(trim($t)), explode('|', (string) $role->hak_akses));

        foreach (self::HAK_AKSES as $akses => $jenis) {
            if (in_array($akses, $token, true)) {
                return $jenis;
            }
        }

        return null;
    }

    public static function relasi(string $jenis): string
    {
        return self::JENIS[$jenis][0];
    }

    public static function model(string $jenis): string
    {
        return self::JENIS[$jenis][1];
    }

    public static function tabel(string $jenis): string
    {
        return self::JENIS[$jenis][2];
    }

    /** User aktif yang seharusnya punya line, tetapi tidak ada yang berjalan atau terjadwal. */
    public static function belumDitempatkan(Builder $query): Builder
    {
        $perJenis = Role::query()->get()
            ->groupBy(fn ($role) => self::jenis($role) ?? '')
            ->forget('');

        return $query->where('status_aktif', true)->where(function ($q) use ($perJenis) {
            // Tanpa role yang perlu line, tidak ada yang cocok.
            $q->whereRaw('1 = 0');

            foreach ($perJenis as $jenis => $roles) {
                $q->orWhere(fn ($sub) => $sub
                    ->whereIn('id_role', $roles->pluck('id_role'))
                    ->whereDoesntHave(self::relasi($jenis), fn ($line) => self::belumBerakhir($line)));
            }
        });
    }

    /**
     * Line sekarang dan berikutnya untuk tiap user di daftar.
     *
     * @return array<int, array{perlu: bool, kini: Collection, nanti: mixed}>
     */
    public static function ringkas(Collection $users): array
    {
        $hasil = [];

        foreach ($users->groupBy(fn ($user) => self::jenis($user->role) ?? '') as $jenis => $kelompok) {
            if ($jenis !== '') {
                $kelompok->load([self::relasi($jenis) => fn ($q) => self::belumBerakhir($q)
                    ->with('line.gedung')
                    ->orderBy('tanggal_bergabung')]);
            }

            foreach ($kelompok as $user) {
                $semua = $jenis === '' ? new Collection() : $user->{self::relasi($jenis)};

                $hasil[$user->id_user] = [
                    'perlu' => $jenis !== '',
                    'kini' => $semua->filter(fn ($p) => self::keadaan($p) === 'kini')->reverse()->values(),
                    'nanti' => $semua->first(fn ($p) => self::keadaan($p) === 'nanti'),
                ];
            }
        }

        return $hasil;
    }

    /** kini, nanti, lewat, atau batal (ditutup sebelum sempat mulai). */
    public static function keadaan($penempatan): string
    {
        $hariIni = now()->toDateString();
        $mulai = $penempatan->tanggal_bergabung?->toDateString() ?? $hariIni;
        $akhir = $penempatan->tanggal_berakhir?->toDateString();

        return match (true) {
            $akhir !== null && $akhir < $mulai => 'batal',
            $akhir !== null && $akhir < $hariIni => 'lewat',
            $mulai > $hariIni => 'nanti',
            default => 'kini',
        };
    }

    /**
     * Akhiri semua penempatan user, apa pun jenisnya. Yang belum mulai dihapus
     * karena tidak pernah terjadi; isinya tetap tercatat di Audit Log.
     */
    public static function tutupSemua(User $user, string $akhir): int
    {
        $hariIni = now()->toDateString();
        $jumlah = 0;

        foreach (self::JENIS as [, $model, $tabel]) {
            $berjalan = self::belumBerakhir($model::query())->where('id_user', $user->id_user)->get();

            [$belumMulai, $ditutup] = $berjalan->partition(
                fn ($p) => $p->tanggal_bergabung?->toDateString() > $hariIni
            );

            foreach ($ditutup as $p) {
                // Tidak pernah berakhir sebelum mulai, misalnya penempatan yang baru mulai hari ini.
                $p->update(['tanggal_berakhir' => max($akhir, $p->tanggal_bergabung?->toDateString() ?? $akhir)]);
            }

            if ($ditutup->isNotEmpty()) {
                AuditLogger::write('Menutup penempatan user', $tabel, $user->id_user, null, [
                    'jumlah_penempatan_ditutup' => $ditutup->count(),
                    'tanggal_berakhir' => $akhir,
                ]);
            }

            self::hapusBelumMulai($belumMulai, $tabel);
            $jumlah += $berjalan->count();
        }

        return $jumlah;
    }

    public static function hapusBelumMulai(iterable $penempatan, string $tabel): void
    {
        foreach ($penempatan as $p) {
            $before = $p->toArray();
            $p->delete();
            AuditLogger::write('Menghapus penempatan yang belum mulai', $tabel, $p->getKey(), $before, null);
        }
    }

    /** @return array<int, int> id line => jumlah user aktif yang sedang bertugas */
    public static function jumlahPerLine(): array
    {
        return array_map('array_sum', self::rincianPerLine());
    }

    /** @return array<int, array<string, int>> id line => sebutan => jumlah user aktif yang sedang bertugas */
    public static function rincianPerLine(): array
    {
        $rincian = [];

        foreach (self::JENIS as $jenis => [, $model]) {
            $perLine = self::belumBerakhir($model::query())
                ->whereDate('tanggal_bergabung', '<=', now()->toDateString())
                ->whereHas('user', fn ($q) => $q->where('status_aktif', true))
                ->selectRaw('id_line_produksi, COUNT(DISTINCT id_user) as jumlah')
                ->groupBy('id_line_produksi')
                ->pluck('jumlah', 'id_line_produksi');

            foreach ($perLine as $line => $orang) {
                $rincian[$line][self::SEBUTAN[$jenis]] = (int) $orang;
            }
        }

        return $rincian;
    }

    /** Lama bertugas, misalnya "12 hari", "8 bulan", atau "3 tahun". */
    public static function lama(CarbonInterface $mulai, ?CarbonInterface $akhir): string
    {
        $akhir = $akhir && $akhir->isPast() ? $akhir : today();
        $hari = max(1, (int) round($mulai->diffInDays($akhir, true)));

        return match (true) {
            $hari < 45 => "{$hari} hari",
            $hari < 700 => round($hari / 30.4) . ' bulan',
            default => round($hari / 365) . ' tahun',
        };
    }

    private static function belumBerakhir($query)
    {
        return $query->where(fn ($q) => $q
            ->whereNull('tanggal_berakhir')
            ->orWhereDate('tanggal_berakhir', '>=', now()->toDateString()));
    }
}
