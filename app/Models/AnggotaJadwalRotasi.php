<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnggotaJadwalRotasi extends Model
{
    protected $table = 'anggota_jadwal_rotasi';

    protected $primaryKey = 'id_anggota_rotasi';

    protected $fillable = [
        'id_jadwal_rotasi',
        'id_user',
        'tanggal_mulai_rotasi',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'id_jadwal_rotasi' => 'integer',
            'id_user' => 'integer',
            'tanggal_mulai_rotasi' => 'date',
            'status_aktif' => 'boolean',
        ];
    }

    public function jadwalRotasi(): BelongsTo
    {
        return $this->belongsTo(
            JadwalRotasiShift::class,
            'id_jadwal_rotasi',
            'id_jadwal_rotasi'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_user',
            'id_user'
        );
    }
}
