<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mesin extends Model
{
    use SoftDeletes;

    protected $table = 'mesin';

    protected $primaryKey = 'id_mesin';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_line_produksi',
        'kode_mesin',
        'qr_token',
        'nama_mesin',
        'kondisi_mesin',
        'tanggal_instalasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_instalasi' => 'date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Auto-generate QR Token
    |--------------------------------------------------------------------------
    |
    | Setiap mesin baru otomatis dapat qr_token (UUID) kalau belum di-set.
    |
    */

    protected static function booted(): void
    {
        static::creating(function ($mesin) {
            $mesin->qr_token = $mesin->qr_token ?? (string) Str::uuid();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    public function line(): BelongsTo
    {
        return $this->belongsTo(
            LineProduksi::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(
            LaporanKerusakan::class,
            'id_mesin',
            'id_mesin'
        );
    }

    public function qrScanLogs(): HasMany
    {
        return $this->hasMany(
            QrScanLog::class,
            'id_mesin',
            'id_mesin'
        );
    }

    public function dataMesinPerJam(): HasMany
    {
        return $this->hasMany(
            DataMesinPerJam::class,
            'id_mesin',
            'id_mesin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helper: URL QR
    |--------------------------------------------------------------------------
    */

    /**
     * Memakai APP_URL, bukan alamat browser saat ini, karena alamat ini
     * dicetak dan harus bisa dibuka dari perangkat lain.
     */
    public function getQrUrlAttribute(): string
    {
        return rtrim((string) config('app.url'), '/') . '/qr/' . $this->qr_token;
    }
}
