<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataMesinPerJam extends Model
{
    protected $table = 'data_mesin_per_jam';

    protected $primaryKey = 'id_data_mesin';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_sesi',
        'id_user',
        'id_mesin',
        'id_line_produksi',
        'tanggal',
        'jam_ke',
        'slot_mulai_at',
        'slot_selesai_at',
        'jumlah_produksi',
        'jumlah_reject',
        'kondisi_mesin',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'id_sesi' => 'integer',
            'id_user' => 'integer',
            'id_mesin' => 'integer',
            'id_line_produksi' => 'integer',
            'tanggal' => 'date',
            'jam_ke' => 'integer',
            'slot_mulai_at' => 'datetime',
            'slot_selesai_at' => 'datetime',
            'jumlah_produksi' => 'integer',
            'jumlah_reject' => 'integer',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(
            SesiShiftOperator::class,
            'id_sesi',
            'id_sesi'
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

    public function mesin(): BelongsTo
    {
        return $this->belongsTo(
            Mesin::class,
            'id_mesin',
            'id_mesin'
        );
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(
            LineProduksi::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function scopeMilikSesi(Builder $query, int $idSesi): Builder
    {
        return $query->where('id_sesi', $idSesi);
    }

    public function rejectRate(): float
    {
        if ($this->jumlah_produksi <= 0) {
            return 0.0;
        }

        return round(
            ($this->jumlah_reject / $this->jumlah_produksi) * 100,
            2
        );
    }
}
