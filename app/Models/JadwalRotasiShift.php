<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalRotasiShift extends Model
{
    protected $table = 'jadwal_rotasi_shift';

    protected $primaryKey = 'id_jadwal_rotasi';

    protected $fillable = [
        'nama_jadwal',
        'interval_hari',
        'urutan_shift',
        'tanggal_mulai',
        'status_aktif',
        'id_user_pembuat',
    ];

    protected function casts(): array
    {
        return [
            'interval_hari' => 'integer',
            'urutan_shift' => 'array',
            'tanggal_mulai' => 'date',
            'status_aktif' => 'boolean',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_user_pembuat',
            'id_user'
        );
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(
            AnggotaJadwalRotasi::class,
            'id_jadwal_rotasi',
            'id_jadwal_rotasi'
        );
    }

    public function riwayatShift(): HasMany
    {
        return $this->hasMany(
            RiwayatShiftPersonel::class,
            'id_jadwal_rotasi',
            'id_jadwal_rotasi'
        );
    }
}
