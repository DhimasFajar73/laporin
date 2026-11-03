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
        'id_shift',
        'tanggal_bergabung',
        'tanggal_berakhir',
    ];

    protected $casts = [
        'id_user' => 'integer',
        'id_line_produksi' => 'integer',
        'id_shift' => 'integer',
        'tanggal_bergabung' => 'date',
        'tanggal_berakhir' => 'date',
    ];

    public function line(): BelongsTo
    {
        return $this->belongsTo(
            LineProduksi::class,
            'id_line_produksi',
            'id_line_produksi'
        );
    }

    public function lineProduksi(): BelongsTo
    {
        return $this->belongsTo(
            LineProduksi::class,
            'id_line_produksi',
            'id_line_produksi'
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

    public function shift(): BelongsTo
    {
        return $this->belongsTo(
            Shift::class,
            'id_shift',
            'id_shift'
        );
    }
}
