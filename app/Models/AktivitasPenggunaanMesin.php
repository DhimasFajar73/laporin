<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AktivitasPenggunaanMesin extends Model
{
    protected $table = 'aktivitas_penggunaan_mesin';

    protected $primaryKey = 'id_aktivitas';

    protected $fillable = [
        'id_penggunaan',
        'jenis_aktivitas',
        'waktu_mulai',
        'waktu_selesai',
        'keterangan',
    ];

    protected $casts = [
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    // Relasi ke sesi penggunaan mesin
    public function penggunaanMesin(): BelongsTo
    {
        return $this->belongsTo(
            PenggunaanMesin::class,
            'id_penggunaan',
            'id_penggunaan'
        );
    }
}
