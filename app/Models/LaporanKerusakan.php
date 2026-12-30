<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class LaporanKerusakan extends Model
{
    protected $table = 'laporan_kerusakan';

    protected $primaryKey = 'id_laporan_kerusakan';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'nomor_tiket',
        'id_user',
        'id_mesin',
        'id_line_produksi',
        'produk',
        'deskripsi_kerusakan',
        'tingkat_urgensi',
        'status_laporan',
        'tanggal_lapor',
        'id_teknisi_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lapor' => 'datetime',
        ];
    }

    /** Termasuk user yang diarsipkan, supaya laporan lama tetap menyebut pelapornya. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user')->withTrashed();
    }

    /** Termasuk mesin yang diarsipkan, supaya laporan lama tetap menyebut mesinnya. */
    public function mesin(): BelongsTo
    {
        return $this->belongsTo(Mesin::class, 'id_mesin', 'id_mesin')->withTrashed();
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(
            LineProduksi::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function teknisiAktif(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_teknisi_aktif',
            'id_user'
        )->withTrashed();
    }

    public function pengalihanTeknisi(): HasMany
    {
        return $this->hasMany(
            PengalihanTeknisi::class,
            'id_laporan_kerusakan',
            'id_laporan_kerusakan'
        );
    }

    public function verifikasi(): HasMany
    {
        return $this->hasMany(
            VerifikasiLaporan::class,
            'id_laporan_kerusakan',
            'id_laporan_kerusakan'
        );
    }

    public function verifikasiAwal(): HasOne
    {
        return $this->hasOne(
            VerifikasiLaporan::class,
            'id_laporan_kerusakan',
            'id_laporan_kerusakan'
        )
            ->where('jenis_verifikasi', 'verifikasi_awal')
            ->orderByDesc('id_verifikasi');
    }

    public function verifikasiAkhir(): HasOne
    {
        return $this->hasOne(
            VerifikasiLaporan::class,
            'id_laporan_kerusakan',
            'id_laporan_kerusakan'
        )
            ->where('jenis_verifikasi', 'verifikasi_akhir')
            ->orderByDesc('id_verifikasi');
    }

    /**
     * Leader yang menyetujui verifikasi awal terbaru menjadi pemilik
     * verifikasi akhir laporan ini. Identitas diambil dari riwayat
     * verifikasi_laporan, bukan dari penempatan line saat ini. Kapan Leader
     * lain boleh menggantikannya diatur di scopeBolehDiverifikasiAkhir.
     */
    public function approvedInitialVerifierId(): ?int
    {
        $idLeader = $this->verifikasi()
            ->where('jenis_verifikasi', 'verifikasi_awal')
            ->where('hasil_verifikasi', 'disetujui')
            ->orderByDesc('id_verifikasi')
            ->value('id_leader');

        return $idLeader !== null ? (int) $idLeader : null;
    }

    public function bisaDiverifikasiAkhirOleh(User $user): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->bolehDiverifikasiAkhir($user)
            ->exists();
    }

    public function riwayatPerbaikan(): HasMany
    {
        return $this->hasMany(
            RiwayatPerbaikan::class,
            'id_laporan_kerusakan',
            'id_laporan_kerusakan'
        );
    }

    /**
     * Kapan pekerjaan yang sedang berjalan dimulai: waktu mulai yang terakhir
     * dicatat, atau saat Leader meminta perbaikan ulang bila catatan terakhir
     * sudah selesai.
     */
    public function mulaiPerbaikan(): ?CarbonInterface
    {
        $terakhir = $this->riwayatPerbaikan()->orderByDesc('id_riwayat')->first();

        if ($terakhir?->status_pekerjaan !== 'selesai') {
            return $terakhir?->waktu_mulai ?? $terakhir?->created_at;
        }

        return $this->verifikasi()
            ->where('jenis_verifikasi', 'verifikasi_akhir')
            ->where('hasil_verifikasi', 'ditolak')
            ->orderByDesc('id_verifikasi')
            ->first()?->created_at;
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(
            LampiranLaporan::class,
            'id_laporan_kerusakan',
            'id_laporan_kerusakan'
        );
    }

    /**
     * Penanggung jawab utama adalah id_teknisi_aktif. Data lama yang belum
     * memiliki kolom tersebut memakai teknisi pada riwayat perbaikan terakhir.
     */
    public function responsibleTechnicianId(): ?int
    {
        if ($this->id_teknisi_aktif !== null) {
            return (int) $this->id_teknisi_aktif;
        }

        $idUser = $this->riwayatPerbaikan()
            ->orderByDesc('id_riwayat')
            ->value('id_user');

        return $idUser !== null ? (int) $idUser : null;
    }

    public function isResponsibleTechnician(int $userId): bool
    {
        return $this->responsibleTechnicianId() === $userId;
    }

    public function scopeResponsibleTechnician(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where(function ($q) use ($userId) {
            $q->where('id_teknisi_aktif', $userId)
                ->orWhere(function ($legacy) use ($userId) {
                    $legacy->whereNull('id_teknisi_aktif')
                        // Dipersempit dulu lewat indeks id_user; tanpa ini subquery di bawah dihitung untuk semua laporan.
                        ->whereIn('id_laporan_kerusakan', RiwayatPerbaikan::query()
                            ->where('id_user', $userId)
                            ->select('id_laporan_kerusakan'))
                        ->whereRaw(
                            '(SELECT rp.id_user FROM riwayat_perbaikan rp
                              WHERE rp.id_laporan_kerusakan = laporan_kerusakan.id_laporan_kerusakan
                              ORDER BY rp.id_riwayat DESC LIMIT 1) = ?',
                            [$userId]
                        );
                });
        });
    }

    /**
     * Laporan yang masih berjalan sehingga mesinnya belum boleh dilaporkan
     * lagi. Laporan yang ditolak Leader tidak mengunci mesin.
     */
    public function scopeMasihBerjalan(Builder $query): Builder
    {
        return $query->whereNotIn('status_laporan', ['selesai', 'ditolak_leader']);
    }

    /** Laporan yang sudah disetujui Leader dan menunggu diambil teknisi. */
    public function scopeSiapDiambil(Builder $query): Builder
    {
        return $query->where('status_laporan', 'disetujui_leader');
    }

    /**
     * Laporan yang bisa ditindaklanjuti Leader ini: verifikasi awal dari semua
     * line, dan verifikasi akhir yang menjadi haknya (lihat
     * scopeBolehDiverifikasiAkhir).
     */
    public function scopeMenungguVerifikasiOleh(Builder $query, User $user): Builder
    {
        return $query->where(function ($q) use ($user) {
            $q->whereRaw('1 = 0');

            if ($user->hasPermission('laporan.verify')) {
                $q->orWhere('status_laporan', 'menunggu_verifikasi_leader');
            }

            if ($user->hasPermission('laporan.final_verify')) {
                $q->orWhere(function ($final) use ($user) {
                    $final->where('status_laporan', 'menunggu_verifikasi_selesai')
                        ->bolehDiverifikasiAkhir($user);
                });
            }
        });
    }

    /**
     * Laporan yang detailnya boleh dibuka Leader ini, untuk daftar Verifikasi.
     * Aturannya harus sama dengan LaporanKerusakanPolicy::view().
     */
    public function scopeBolehDibukaLeader(Builder $query, User $user): Builder
    {
        if ($user->hasPermission('dashboard.analytics')) {
            return $query;
        }

        return $query->where(fn ($q) => $q
            ->where('status_laporan', 'menunggu_verifikasi_leader')
            ->orWhere('id_user', $user->id_user)
            ->orWhereIn('id_line_produksi', $user->accessibleLeaderLineIds())
            ->orWhereHas('verifikasi', fn ($v) => $v->where('id_leader', $user->id_user)));
    }

    /** Id Leader pemilik verifikasi akhir, sebagai subquery SQL. */
    private const SQL_PEMILIK_VERIFIKASI_AKHIR = "(SELECT vl.id_leader FROM verifikasi_laporan vl
        WHERE vl.id_laporan_kerusakan = laporan_kerusakan.id_laporan_kerusakan
          AND vl.jenis_verifikasi = 'verifikasi_awal'
          AND vl.hasil_verifikasi = 'disetujui'
        ORDER BY vl.id_verifikasi DESC LIMIT 1)";

    /**
     * Laporan yang verifikasi akhirnya menjadi hak Leader ini: yang verifikasi
     * awalnya ia setujui sendiri, atau laporan di line penempatan aktifnya
     * yang pemiliknya sudah tidak ada. Pemilik dianggap tidak ada bila akunnya
     * nonaktif, keluar, atau diarsipkan, rolenya tidak lagi berhak, atau
     * penempatannya di line laporan sudah berakhir. Leader dari line lain yang
     * memang tidak pernah ditempatkan di line itu tidak dianggap pindah.
     */
    public function scopeBolehDiverifikasiAkhir(Builder $query, User $user): Builder
    {
        $hariIni = now()->toDateString();

        $rolePemilik = Role::all()
            ->filter(fn (Role $role) => $role->hasAllPermissions(['laporan.verify', 'laporan.final_verify']))
            ->modelKeys();

        $penempatanDiLine = fn () => LeaderLine::query()
            ->whereColumn('leader_lines.id_user', 'users.id_user')
            ->whereColumn('leader_lines.id_line_produksi', 'laporan_kerusakan.id_line_produksi');

        $pemilikMasihAda = User::query()
            ->whereRaw('users.id_user = ' . self::SQL_PEMILIK_VERIFIKASI_AKHIR)
            ->where('status_aktif', true)
            ->where(fn ($q) => $q->whereNull('tanggal_berakhir_join')
                ->orWhereDate('tanggal_berakhir_join', '>', $hariIni))
            ->whereIn('id_role', $rolePemilik)
            ->where(fn ($q) => $q
                ->whereNotExists($penempatanDiLine()->whereDate('tanggal_berakhir', '<', $hariIni))
                ->orWhereExists($penempatanDiLine()
                    ->where(fn ($p) => $p->whereNull('tanggal_bergabung')
                        ->orWhereDate('tanggal_bergabung', '<=', $hariIni))
                    ->where(fn ($p) => $p->whereNull('tanggal_berakhir')
                        ->orWhereDate('tanggal_berakhir', '>=', $hariIni))));

        return $query->where(fn ($q) => $q
            ->whereRaw(self::SQL_PEMILIK_VERIFIKASI_AKHIR . ' = ?', [$user->id_user])
            ->orWhere(fn ($pengganti) => $pengganti
                ->whereIn('id_line_produksi', $user->accessibleLeaderLineIds())
                ->whereNotExists($pemilikMasihAda)));
    }

    /** Status yang sedang dikerjakan teknisi, termasuk perbaikan ulang. */
    public const STATUS_DIKERJAKAN = [
        'diambil_teknisi',
        'dalam_pengecekan',
        'menunggu_sparepart',
        'sedang_diperbaiki',
        'perbaikan_ulang',
    ];

    /** Sedang dikerjakan, tetapi teknisinya sudah nonaktif atau berganti role. */
    public function teknisiBerhenti(): bool
    {
        return in_array($this->status_laporan, self::STATUS_DIKERJAKAN, true)
            && $this->id_teknisi_aktif !== null
            && !$this->teknisiAktif?->hasPermission('laporan.repair');
    }

    /** Jumlah laporan per status dari query daftar, tanpa mengubah query itu. */
    public static function jumlahPerStatus(Builder $query): Collection
    {
        return (clone $query)->reorder()->toBase()
            ->select('status_laporan')
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('status_laporan')
            ->pluck('jumlah', 'status_laporan')
            ->map(fn ($jumlah) => (int) $jumlah);
    }

    /**
     * Menit dari laporan dibuat sampai perbaikan terakhir selesai. Memakai
     * relasi riwayatPerbaikan yang sudah dimuat.
     */
    public function durasiPenyelesaian(): ?int
    {
        $selesai = $this->riwayatPerbaikan
            ->where('status_pekerjaan', 'selesai')
            ->sortByDesc('waktu_selesai')
            ->first()?->waktu_selesai;

        if ($this->status_laporan !== 'selesai' || !$selesai || !$this->tanggal_lapor) {
            return null;
        }

        return (int) $this->tanggal_lapor->diffInMinutes($selesai);
    }

    public function statusLabel(): string
    {
        return config(
            'laporin.report_statuses.' . $this->status_laporan,
            $this->status_laporan
        );
    }

    public function urgencyLabel(): string
    {
        return config(
            'laporin.urgencies.' . $this->tingkat_urgensi,
            $this->tingkat_urgensi
        );
    }
}