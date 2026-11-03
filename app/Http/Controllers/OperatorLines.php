<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperatorLine extends Model
{
    protected $table = 'operator_lines';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'id_user',
        'id_line_produksi',
        'tanggal_bergabung',
        'tanggal_berakhir',
    ];

    protected $casts = [
        'tanggal_bergabung' => 'date',
        'tanggal_berakhir' => 'date',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relasi ke Line Produksi
    |--------------------------------------------------------------------------
    */

    public function lineProduksi(): BelongsTo
    {
        return $this->belongsTo(
            LineProduksi::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi ke User
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_user',
            'id_user'
        );
    }
}