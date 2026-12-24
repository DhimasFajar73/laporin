<?php

namespace App\Models;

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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function mesin(): BelongsTo
    {
        return $this->belongsTo(Mesin::class, 'id_mesin', 'id_mesin');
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
        );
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
     * Leader yang menyetujui verifikasi awal terbaru menjadi pemilik tetap
     * verifikasi akhir laporan ini. Identitas diambil dari riwayat
     * verifikasi_laporan, bukan dari penempatan line saat ini.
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

    public function isFinalVerificationOwner(int $userId): bool
    {
        return $this->approvedInitialVerifierId() === $userId;
    }

    public function riwayatPerbaikan(): HasMany
    {
        return $this->hasMany(
            RiwayatPerbaikan::class,
            'id_laporan_kerusakan',
            'id_laporan_kerusakan'
        );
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
     * line, dan verifikasi akhir yang verifikasi awalnya ia setujui sendiri
     * (lihat approvedInitialVerifierId).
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
                        ->whereRaw(
                            "(SELECT vl.id_leader FROM verifikasi_laporan vl
                              WHERE vl.id_laporan_kerusakan = laporan_kerusakan.id_laporan_kerusakan
                                AND vl.jenis_verifikasi = 'verifikasi_awal'
                                AND vl.hasil_verifikasi = 'disetujui'
                              ORDER BY vl.id_verifikasi DESC LIMIT 1) = ?",
                            [$user->id_user]
                        );
                });
            }
        });
    }

    /** Status yang sedang dikerjakan teknisi, termasuk perbaikan ulang. */
    public const STATUS_DIKERJAKAN = [
        'diambil_teknisi',
        'dalam_pengecekan',
        'menunggu_sparepart',
        'sedang_diperbaiki',
        'perbaikan_ulang',
    ];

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