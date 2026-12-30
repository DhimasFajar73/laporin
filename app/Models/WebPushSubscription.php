<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebPushSubscription extends Model
{
    protected $table = 'web_push_subscriptions';

    protected $fillable = [
        'id_user',
        'endpoint_hash',
        'endpoint',
        'p256dh',
        'auth',
        'content_encoding',
        'user_agent',
    ];

    protected $hidden = [
        'endpoint',
        'endpoint_hash',
        'p256dh',
        'auth',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
