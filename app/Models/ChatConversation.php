<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatConversation extends Model
{
    protected $table = 'chat_conversations';

    protected $primaryKey = 'id_conversation';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'conversation_type',
        'name',
        'avatar',
        'created_by',
        'personal_user_one_id',
        'personal_user_two_id',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    public function personalUserOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'personal_user_one_id', 'id_user');
    }

    public function personalUserTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'personal_user_two_id', 'id_user');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ChatParticipant::class, 'id_conversation', 'id_conversation');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'id_conversation', 'id_conversation');
    }

    public function latestMessage()
    {
        return $this->hasOne(ChatMessage::class, 'id_conversation', 'id_conversation')->latestOfMany('id_message');
    }

    public function isPersonal(): bool
    {
        return $this->conversation_type === 'personal';
    }

    public function isGroup(): bool
    {
        return $this->conversation_type === 'group';
    }
}
