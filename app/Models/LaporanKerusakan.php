<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
        'deskripsi_kerusakan',
        'tingkat_urgensi',
        'status_laporan',
        'tanggal_lapor',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lapor' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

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
        return $this->belongsTo(LineProduksi::class, 'id_line_produksi', 'id_line_produksi');
    }

    public function verifikasi(): HasMany
    {
        return $this->hasMany(
            VerifikasiLaporan::class,
            'id_laporan_kerusakan',
            'id_laporan_kerusakan'
        );
    }

    /**
     * Verifikasi awal terbaru.
     * Dipakai untuk menampilkan badge "Awal · Disetujui/Ditolak"
     * pada halaman riwayat verifikasi leader.
     */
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

    /**
     * Verifikasi akhir terbaru.
     * Satu laporan bisa punya >1 verifikasi akhir (ditolak lalu disetujui),
     * jadi kita ambil yang paling baru.
     */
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

    /*
    |--------------------------------------------------------------------------
    | Helper Label
    |--------------------------------------------------------------------------
    */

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