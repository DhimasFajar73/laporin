<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatShiftPersonel extends Model
{
    protected $table = 'riwayat_shift_personel';

    protected $primaryKey = 'id_riwayat_shift';

    protected $fillable = [
        'id_user',
        'id_shift',
        'id_jadwal_rotasi',
        'berlaku_mulai',
        'berlaku_sampai',
        'sumber_perubahan',
    ];

    protected function casts(): array
    {
        return [
            'id_user' => 'integer',
            'id_shift' => 'integer',
            'id_jadwal_rotasi' => 'integer',
            'berlaku_mulai' => 'datetime',
            'berlaku_sampai' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_user',
            'id_user'
        );
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(
            Shift::class,
            'id_shift',
            'id_shift'
        );
    }

    public function jadwalRotasi(): BelongsTo
    {
        return $this->belongsTo(
            JadwalRotasiShift::class,
            'id_jadwal_rotasi',
            'id_jadwal_rotasi'
        );
    }
}
