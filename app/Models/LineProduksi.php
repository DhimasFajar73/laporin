<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LineProduksi extends Model
{
    protected $table = 'line_produksi';

    protected $primaryKey = 'id_line_produksi';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_gedung',
        'kode_line',
        'nama_line_produksi',
        'deskripsi',
    ];

    public function gedung(): BelongsTo
    {
        return $this->belongsTo(
            Gedung::class,
            'id_gedung',
            'id_gedung'
        );
    }

    public function mesins(): HasMany
    {
        return $this->hasMany(
            Mesin::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(
            LaporanKerusakan::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function leaders(): HasMany
    {
        return $this->hasMany(
            LeaderLine::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function teknisis(): HasMany
    {
        return $this->hasMany(
            TeknisiLine::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function operators(): HasMany
    {
        return $this->hasMany(
            OperatorLine::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function maintenanceSupports(): HasMany
    {
        return $this->hasMany(
            MaintenanceSupportLine::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }
}