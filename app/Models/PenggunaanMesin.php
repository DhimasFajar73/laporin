<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenggunaanMesin extends Model
{
    protected $table = 'penggunaan_mesin';

    protected $primaryKey = 'id_penggunaan';

    protected $fillable = [
        'id_user',
        'id_mesin',
        'id_shift',
        'waktu_mulai',
        'waktu_selesai',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    // Relasi ke user/operator
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    // Relasi ke mesin
    public function mesin(): BelongsTo
    {
        return $this->belongsTo(Mesin::class, 'id_mesin', 'id_mesin');
    }

    // Relasi ke shift
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'id_shift', 'id_shift');
    }

    // Relasi ke data produksi per jam
    public function produksiPerJam(): HasMany
    {
        return $this->hasMany(
            ProduksiPerJam::class,
            'id_penggunaan',
            'id_penggunaan'
        );
    }

    // Relasi ke aktivitas penggunaan mesin
    public function aktivitas(): HasMany
    {
        return $this->hasMany(
            AktivitasPenggunaanMesin::class,
            'id_penggunaan',
            'id_penggunaan'
        );
    }
}
