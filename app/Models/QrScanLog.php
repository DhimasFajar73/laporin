<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QrScanLog extends Model
{
    public const ACTION_QR_SCAN = 'qr_scan';

    public const ACTION_MANUAL_LOOKUP = 'manual_lookup';

    public const ACTION_CHECKIN_SCAN = 'checkin_scan';

    public const HASIL_BERHASIL = 'berhasil';

    public const HASIL_GAGAL = 'gagal';

    protected $table = 'qr_scan_logs';

    protected $primaryKey = 'id_scan';

    public $timestamps = false;

    protected $fillable = [
        'id_mesin',
        'qr_token',
        'id_user',
        'action',
        'hasil',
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