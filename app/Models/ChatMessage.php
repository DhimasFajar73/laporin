<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Pesan hanya terlihat oleh peserta, sejak ia bergabung dan sejak terakhir ia menghapus chat.
     */
    public function scopeTerlihatOleh(Builder $query, int $userId): void
    {
        $query->whereExists(fn ($q) => $q
            ->selectRaw('1')
            ->from('chat_participants')
            ->whereColumn('chat_participants.id_conversation', 'chat_messages.id_conversation')
            ->where('chat_participants.id_user', $userId)
            ->whereColumn('chat_participants.joined_at', '<=', 'chat_messages.created_at')
            ->whereRaw('chat_messages.id_message > COALESCE(chat_participants.dihapus_sampai, 0)'));
    }

    public function scopeBelumDibacaOleh(Builder $query, int $userId): void
    {
        $query->whereNull('chat_messages.removed_at')
            ->where('id_sender', '!=', $userId)
            ->whereDoesntHave('reads', fn (Builder $q) => $q->where('id_user', $userId));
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
