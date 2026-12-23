<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProduksiPerJam extends Model
{
    protected $table = 'produksi_per_jam';

    protected $primaryKey = 'id_produksi';

    protected $fillable = [
        'id_penggunaan',
        'jam_mulai',
        'jam_selesai',
        'jumlah_output',
        'jumlah_reject',
        'keterangan',
    ];

    protected $casts = [
        'jam_mulai' => 'datetime',
        'jam_selesai' => 'datetime',
        'jumlah_output' => 'integer',
        'jumlah_reject' => 'integer',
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

    // Relasi ke riwayat perubahan produksi
    public function riwayatPerubahan(): HasMany
    {
        return $this->hasMany(
            RiwayatPerubahanProduksi::class,
            'id_produksi',
            'id_produksi'
        );
    }
}
