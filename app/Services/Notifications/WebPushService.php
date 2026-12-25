<?php

namespace App\Services\Notifications;

use App\Models\ChatConversation;
use App\Models\WebPushSubscription;
use GuzzleHttp\Client as GuzzleClient;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class WebPushService
{
    public function isConfigured(): bool
    {
        $config = $this->config();

        if (!($config['enabled'] ?? false)) {
            return false;
        }

        $vapid = (array) ($config['vapid'] ?? []);
        $publicKey = trim((string) ($vapid['public_key'] ?? ''));
        $privateKey = trim((string) ($vapid['private_key'] ?? ''));
        $subject = trim((string) ($vapid['subject'] ?? ''));

        if ($publicKey === '' || $privateKey === '' || $subject === '') {
            return false;
        }

        if (!str_starts_with($subject, 'mailto:') && filter_var($subject, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        return true;
    }

    public function publicKey(): ?string
    {
        if (!$this->isConfigured()) {
            return null;
        }

        return trim((string) config('webpush.vapid.public_key'));
    }

    /**
     * @return array{status: string, status_code: ?int, error: ?string, retryable: bool}
     */
    public function send(WebPushSubscription $subscription, array $payload): array
    {
        if (!$this->isConfigured()) {
            return [
                'status' => 'skipped',
                'status_code' => null,
                'error' => 'Web Push belum dikonfigurasi.',
                'retryable' => false,
            ];
        }

        $json = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($json === false) {
            return [
                'status' => 'failed',
                'status_code' => null,
                'error' => 'Payload Web Push tidak dapat disusun.',
                'retryable' => false,
            ];
        }

        $contentEncoding = in_array(
            (string) $subscription->content_encoding,
            ['aes128gcm', 'aesgcm'],
            true
        ) ? (string) $subscription->content_encoding : 'aes128gcm';

        try {
            $auth = [
                'VAPID' => [
                    'subject' => (string) config('webpush.vapid.subject'),
                    'publicKey' => (string) config('webpush.vapid.public_key'),
                    'privateKey' => (string) config('webpush.vapid.private_key'),
                ],
            ];

            $timeout = max(1, min((int) config('webpush.timeout', 10), 30));
            $client = new GuzzleClient([
                'timeout' => $timeout,
                'connect_timeout' => $timeout,
            ]);

            $webPush = new WebPush($auth, [
                'TTL' => max(60, (int) config('webpush.ttl', 3600)),
                'urgency' => in_array(
                    config('webpush.urgency', 'normal'),
                    ['very-low', 'low', 'normal', 'high'],
                    true
                ) ? config('webpush.urgency', 'normal') : 'normal',
            ], $client);

            $pushSubscription = Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->p256dh,
                'authToken' => $subscription->auth,
                'contentEncoding' => $contentEncoding,
            ]);

            $webPush->queueNotification($pushSubscription, $json);
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'status_code' => null,
                'error' => 'Gagal menyiapkan Web Push: ' . mb_substr($e->getMessage(), 0, 180),
                'retryable' => true,
            ];
        }

        try {
            foreach ($webPush->flush() as $report) {
                $response = $report->getResponse();
                $statusCode = $response?->getStatusCode();

                if ($report->isSuccess()) {
                    return [
                        'status' => 'sent',
                        'status_code' => $statusCode,
                        'error' => null,
                        'retryable' => false,
                    ];
                }

                if ($report->isSubscriptionExpired() || in_array($statusCode, [404, 410], true)) {
                    return [
                        'status' => 'expired',
                        'status_code' => $statusCode,
                        'error' => 'Subscription Web Push sudah kedaluwarsa atau tidak valid.',
                        'retryable' => false,
                    ];
                }

                return [
                    'status' => 'failed',
                    'status_code' => $statusCode,
                    'error' => 'Push service menolak pengiriman: ' . mb_substr($report->getReason(), 0, 180),
                    'retryable' => $statusCode === null || $statusCode >= 500 || $statusCode === 429,
                ];
            }
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'status_code' => null,
                'error' => 'Gagal mengirim Web Push: ' . mb_substr($e->getMessage(), 0, 180),
                'retryable' => true,
            ];
        }

        return [
            'status' => 'failed',
            'status_code' => null,
            'error' => 'Push service tidak mengembalikan status pengiriman.',
            'retryable' => true,
        ];
    }

    /**
     * @return array{title: string, body: string, url: string, icon: string, badge: string, tag: string}
     */
    public function buildPayload(
        string $message,
        string $url,
        string $eventKey,
        string $ticket = ''
    ): array {
        $title = $ticket !== ''
            ? 'LaporIN · ' . $ticket
            : 'LaporIN';

        return [
            'title' => $title,
            'body' => mb_substr(trim($message), 0, 500),
            'url' => $url,
            'icon' => asset('android-chrome-192x192.png'),
            'badge' => asset('favicon-32x32.png'),
            'tag' => 'laporin-' . substr(hash('sha256', $eventKey), 0, 32),
        ];
    }

    /**
     * Tanpa isi pesan. Tag yang sama membuat notifikasi baru menggantikan yang lama.
     */
    public function buildChatPayload(ChatConversation $conversation, string $sender, int $unread, bool $ring): array
    {
        $jumlah = $unread > 1 ? "{$unread} pesan baru" : 'Pesan baru';

        return [
            'title' => $conversation->isGroup() ? "{$jumlah} di {$conversation->name}" : "{$jumlah} dari {$sender}",
            'body' => 'Buka LaporIN untuk membacanya.',
            'url' => route('chat.index', ['c' => $conversation->id_conversation]),
            'icon' => asset('android-chrome-192x192.png'),
            'badge' => asset('favicon-32x32.png'),
            'tag' => 'laporin-chat-' . $conversation->id_conversation,
            'renotify' => $ring,
        ];
    }

    protected function config(): array
    {
        return (array) config('webpush', []);
    }
}
