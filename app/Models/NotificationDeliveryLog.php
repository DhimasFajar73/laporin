<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationDeliveryLog extends Model
{
    protected $table = 'notification_delivery_logs';

    protected $fillable = [
        'id_laporan_kerusakan',
        'id_user',
        'channel',
        'event_key',
        'destination',
        'idempotency_key',
        'message',
        'status',
        'attempts',
        'last_error',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}
