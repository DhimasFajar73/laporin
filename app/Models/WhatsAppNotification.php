<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppNotification extends Model
{
    protected $table = 'whatsapp_notifications';

    protected $primaryKey = 'id_whatsapp_notification';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_laporan_kerusakan',
        'id_user',
        'event_key',
        'target',
        'message',
        'status',
        'provider',
        'provider_message_id',
        'attempts',
        'error',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(
            LaporanKerusakan::class,
            'id_laporan_kerusakan',
            'id_laporan_kerusakan'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
