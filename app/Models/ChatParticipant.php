<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatParticipant extends Model
{
    protected $table = 'chat_participants';

    protected $primaryKey = 'id_participant';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_conversation',
        'id_user',
        'role_in_conversation',
        'joined_at',
        'disematkan_pada',
        'dibisukan_pada',
        'dihapus_sampai',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'disematkan_pada' => 'datetime',
            'dibisukan_pada' => 'datetime',
            'dihapus_sampai' => 'integer',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'id_conversation', 'id_conversation');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
