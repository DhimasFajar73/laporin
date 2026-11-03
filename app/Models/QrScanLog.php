<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QrScanLog extends Model
{
    protected $table = 'qr_scan_logs';

    protected $primaryKey = 'id_scan';

    public $timestamps = false;

    protected $fillable = [
        'id_mesin',
        'id_user',
        'action',
        'ip_address',
        'user_agent',
        'scanned_at',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relasi ke Mesin
    |--------------------------------------------------------------------------
    */

    public function mesin(): BelongsTo
    {
        return $this->belongsTo(
            Mesin::class,
            'id_mesin',
            'id_mesin'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi ke User (nullable)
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