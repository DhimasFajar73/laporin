<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Str;

/**
 * Sinyal realtime untuk peserta percakapan.
 *
 * Payload sengaja kecil (tanpa isi lengkap) karena ukuran pesan WebSocket
 * dibatasi. Browser mengambil isi pesan lewat endpoint yang terotorisasi.
 */
class ChatUpdated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable;

    /**
     * @param  array<int, int>  $recipientIds
     */
    public function __construct(
        public string $aksi,
        public int $conversationId,
        public array $recipientIds,
        public int $actorId,
        public ?string $actorName = null,
        public ?string $preview = null
    ) {}

    public static function previewOf(ChatMessage $message): string
    {
        if ($message->removed_at) {
            return 'Pesan dihapus';
        }

        if (filled($message->isi)) {
            return Str::limit($message->isi, 100);
        }

        return $message->message_type === 'image' ? 'Mengirim gambar' : 'Mengirim dokumen';
    }

    public function broadcastOn(): array
    {
        return array_map(
            fn (int $id) => new PrivateChannel('laporin.user.' . $id),
            $this->recipientIds
        );
    }

    public function broadcastAs(): string
    {
        return 'chat.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'aksi' => $this->aksi,
            'conversation_id' => $this->conversationId,
            'actor_id' => $this->actorId,
            'actor_name' => $this->actorName,
            'preview' => $this->preview,
        ];
    }
}
