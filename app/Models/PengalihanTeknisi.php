<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengalihanTeknisi extends Model
{
    protected $table = 'pengalihan_teknisi';

    protected $primaryKey = 'id_pengalihan';

    protected $fillable = [
        'id_laporan_kerusakan',
        'id_teknisi_lama',
        'id_teknisi_baru',
        'id_leader',
        'alasan',
    ];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(
            LaporanKerusakan::class,
            'id_laporan_kerusakan',
            'id_laporan_kerusakan'
        );
    }

    public function teknisiLama(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_teknisi_lama', 'id_user')->withTrashed();
    }

    public function teknisiBaru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_teknisi_baru', 'id_user')->withTrashed();
    }

    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_leader', 'id_user')->withTrashed();
    }
}