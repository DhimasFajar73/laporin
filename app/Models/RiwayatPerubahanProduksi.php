<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPerubahanProduksi extends Model
{
    protected $table = 'riwayat_perubahan_produksi';

    protected $primaryKey = 'id_riwayat';

    protected $fillable = [
        'id_produksi',
        'id_user',
        'output_sebelumnya',
        'reject_sebelumnya',
        'keterangan_sebelumnya',
        'output_sesudahnya',
        'reject_sesudahnya',
        'keterangan_sesudahnya',
        'waktu_perubahan',
    ];

    protected $casts = [
        'output_sebelumnya' => 'integer',
        'reject_sebelumnya' => 'integer',
        'output_sesudahnya' => 'integer',
        'reject_sesudahnya' => 'integer',
        'waktu_perubahan' => 'datetime',
    ];

    public function produksi(): BelongsTo
    {
        return $this->belongsTo(
            ProduksiPerJam::class,
            'id_produksi',
            'id_produksi'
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
