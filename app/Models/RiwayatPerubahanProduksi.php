<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPerubahanProduksi extends Model
{
    protected $table = 'riwayat_perubahan_produksi';

    protected $primaryKey = 'id_riwayat';

    protected $fillable = [
        'id_data_mesin',
        'id_user',
        'produksi_sebelumnya',
        'reject_sebelumnya',
        'kondisi_sebelumnya',
        'catatan_sebelumnya',
        'produksi_sesudahnya',
        'reject_sesudahnya',
        'kondisi_sesudahnya',
        'catatan_sesudahnya',
    ];

    protected function casts(): array
    {
        return [
            'id_data_mesin' => 'integer',
            'id_user' => 'integer',
            'produksi_sebelumnya' => 'integer',
            'reject_sebelumnya' => 'integer',
            'produksi_sesudahnya' => 'integer',
            'reject_sesudahnya' => 'integer',
        ];
    }

    public function dataMesin(): BelongsTo
    {
        return $this->belongsTo(
            DataMesinPerJam::class,
            'id_data_mesin',
            'id_data_mesin'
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
