<?php

namespace App\Jobs;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\User;
use App\Models\WebPushSubscription;
use App\Services\Notifications\WebPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Notifikasi browser untuk pesan masuk, satu job per percakapan per perangkat.
 *
 * Job ditunda beberapa detik: penerima yang sedang membuka percakapannya sudah
 * menandai pesan itu dibaca, dan pesan beruntun cukup menjadi satu notifikasi.
 * Isi pesan tidak pernah dikirim karena bisa terbaca di layar terkunci.
 */
class SendChatPushJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /** Lebih lama dari jeda penyegaran halaman Pesan saat WebSocket mati (4 detik). */
    public const JEDA = 8;

    /** Pesan berikutnya dalam rentang ini memperbarui notifikasi tanpa bunyi. */
    private const JEDA_BUNYI = 60;

    public int $tries = 3;

    public array $backoff = [10, 30];

    public int $timeout = 40;

    public int $uniqueFor = 300;

    public function __construct(
        public int $conversationId,
        public int $subscriptionId
    ) {
        $this->onQueue((string) config('webpush.queue', 'default'));
        $this->delay(self::JEDA);
    }

    public function uniqueId(): string
    {
        return $this->conversationId . '-' . $this->subscriptionId;
    }

    /**
     * Jadwalkan untuk semua peserta selain pengirim yang tidak membisukan percakapan.
     */
    public static function untuk(int $conversationId, int $senderId): void
    {
        if (!app(WebPushService::class)->isConfigured()) {
            return;
        }

        WebPushSubscription::query()
            ->whereIn('id_user', ChatParticipant::query()
                ->select('id_user')
                ->where('id_conversation', $conversationId)
                ->where('id_user', '!=', $senderId)
                ->whereNull('dibisukan_pada'))
            ->pluck('id')
            ->each(fn (int $id) => self::dispatch($conversationId, $id));
    }

    public function handle(WebPushService $webPush): void
    {
        $subscription = WebPushSubscription::with('user')->find($this->subscriptionId);
        $conversation = ChatConversation::find($this->conversationId);
        $user = $subscription?->user;

        if (!$user?->status_aktif || !$conversation || !$webPush->isConfigured()) {
            return;
        }

        $userId = (int) $user->id_user;

        // Diperiksa lagi: bisa saja dibisukan atau dikeluarkan dari grup selama jeda.
        $bolehTahu = $conversation->participants()
            ->where('id_user', $userId)
            ->whereNull('dibisukan_pada')
            ->exists();

        if (!$bolehTahu) {
            return;
        }

        $belumDibaca = fn () => ChatMessage::query()
            ->where('id_conversation', $this->conversationId)
            ->terlihatOleh($userId)
            ->belumDibacaOleh($userId);

        $terakhir = $belumDibaca()->with('sender')->orderByDesc('id_message')->first();
        $kunci = 'chat-push:' . $this->uniqueId();

        if (!$terakhir || $terakhir->id_message <= (int) Cache::get($kunci)) {
            return;
        }

        $hasil = $webPush->send($subscription, $webPush->buildChatPayload(
            $conversation,
            $terakhir->sender?->nama_user ?? 'Pengguna',
            $belumDibaca()->count(),
            !Cache::has($kunci . ':bunyi')
        ));

        match (true) {
            $hasil['status'] === 'sent' => $this->catat($kunci, (int) $terakhir->id_message),
            $hasil['status'] === 'expired' => $subscription->delete(),
            $hasil['retryable'] => throw new RuntimeException((string) $hasil['error']),
            default => null,
        };
    }

    private function catat(string $kunci, int $idPesan): void
    {
        Cache::put($kunci, $idPesan, now()->addDay());
        Cache::add($kunci . ':bunyi', true, self::JEDA_BUNYI);
    }
}
