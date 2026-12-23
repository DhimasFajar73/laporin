<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class ChatMessage extends Model
{
    protected $table = 'chat_messages';

    protected $primaryKey = 'id_message';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_conversation',
        'id_sender',
        'message_type',
        'isi',
        'edited_at',
        'removed_at',
    ];

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
            'removed_at' => 'datetime',
        ];
    }

    /**
     * Isi pesan disimpan terenkripsi (AES-256, kunci APP_KEY). Satu pesan yang
     * gagal didekripsi tidak boleh membuat seluruh percakapan gagal dibuka.
     */
    protected function isi(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): ?string {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException) {
                    return '[Pesan tidak dapat dibuka]';
                }
            },
            set: fn (?string $value): ?string => $value === null ? null : Crypt::encryptString($value),
        );
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'id_conversation', 'id_conversation');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_sender', 'id_user');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(ChatMessageRead::class, 'id_message', 'id_message');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ChatAttachment::class, 'id_message', 'id_message');
    }
}
