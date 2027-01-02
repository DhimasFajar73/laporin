<?php

namespace App\Services\Notifications;

use App\Jobs\SendTelegramNotificationJob;
use App\Jobs\SendWebPushNotificationJob;
use App\Models\LaporanKerusakan;
use App\Models\NotificationDeliveryLog;
use App\Models\TelegramConnection;
use App\Models\User;
use App\Models\WebPushSubscription;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class NotificationDeliveryService
{
    public function __construct(
        protected TelegramBotService $telegram,
        protected WebPushService $webPush
    ) {}

    public function eventKey(
        User $user,
        LaporanKerusakan $laporan,
        string $message,
        ?string $eventKey = null
    ): string {
        $suffix = $eventKey !== null && trim($eventKey) !== ''
            ? trim($eventKey)
            : 'msg:' . sha1($message);

        return 'laporan:' . $laporan->id_laporan_kerusakan
            . ':user:' . $user->id_user
            . ':' . $suffix;
    }

    public function queueTelegram(
        User $user,
        LaporanKerusakan $laporan,
        string $message,
        ?string $eventKey = null
    ): ?NotificationDeliveryLog {
        if (!$this->telegram->isConfigured()) {
            return null;
        }

        $connection = TelegramConnection::query()
            ->where('id_user', $user->id_user)
            ->first();

        if (!$connection) {
            return null;
        }

        $baseKey = $this->eventKey($user, $laporan, $message, $eventKey);
        $log = $this->reserve(
            'telegram',
            $baseKey,
            $user,
            $laporan,
            (string) $connection->chat_id,
            $message
        );

        if ($log->wasRecentlyCreated) {
            $this->safeDispatch(SendTelegramNotificationJob::class, $log);
        }

        return $log;
    }

    /** Kabar tentang akun, tanpa laporan. Selalu dikirim: setiap kejadian berbeda. */
    public function queueTelegramAkun(User $user, string $message): ?NotificationDeliveryLog
    {
        $connection = $this->telegram->isConfigured()
            ? TelegramConnection::query()->where('id_user', $user->id_user)->first()
            : null;

        if (!$connection) {
            return null;
        }

        $log = $this->reserve('telegram', 'akun:' . Str::uuid(), $user, null, (string) $connection->chat_id, $message);
        $this->safeDispatch(SendTelegramNotificationJob::class, $log);

        return $log;
    }

    /**
     * @return array<int, NotificationDeliveryLog>
     */
    public function queueWebPush(
        User $user,
        LaporanKerusakan $laporan,
        string $message,
        ?string $eventKey = null
    ): array {
        if (!$this->webPush->isConfigured()) {
            return [];
        }

        $subscriptions = WebPushSubscription::query()
            ->where('id_user', $user->id_user)
            ->orderBy('id')
            ->get();

        if ($subscriptions->isEmpty()) {
            return [];
        }

        $baseKey = $this->eventKey($user, $laporan, $message, $eventKey);
        $logs = [];

        foreach ($subscriptions as $subscription) {
            try {
                $log = $this->reserve(
                    'webpush',
                    $baseKey,
                    $user,
                    $laporan,
                    (string) $subscription->id,
                    $message
                );

                if ($log->wasRecentlyCreated) {
                    $this->safeDispatch(SendWebPushNotificationJob::class, $log);
                }

                $logs[] = $log;
            } catch (Throwable $e) {
                // Kegagalan satu perangkat tidak boleh menghalangi perangkat lain.
                Log::warning('Gagal menyiapkan notifikasi Web Push untuk perangkat.', [
                    'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
                    'id_user' => $user->id_user,
                    'subscription_id' => $subscription->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $logs;
    }

    protected function reserve(
        string $channel,
        string $baseKey,
        User $user,
        ?LaporanKerusakan $laporan,
        string $destination,
        string $message
    ): NotificationDeliveryLog {
        $idempotencyKey = hash('sha256', implode('|', [
            $channel,
            $baseKey,
            (string) $user->id_user,
            $destination,
        ]));

        return NotificationDeliveryLog::query()->createOrFirst(
            ['idempotency_key' => $idempotencyKey],
            [
                'id_laporan_kerusakan' => $laporan?->id_laporan_kerusakan,
                'id_user' => $user->id_user,
                'channel' => $channel,
                'event_key' => mb_substr($baseKey, 0, 150),
                'destination' => $destination,
                'message' => $message,
                'status' => 'pending',
            ]
        );
    }

    protected function safeDispatch(string $jobClass, NotificationDeliveryLog $log): void
    {
        try {
            $pending = $jobClass::dispatch($log->id);

            if ((bool) config('notifications.dispatch_after_commit', true)) {
                $pending->afterCommit();
            }
        } catch (Throwable $e) {
            // Kegagalan kanal eksternal tidak boleh menggagalkan alur bisnis.
            Log::warning('Gagal mengantrekan notifikasi eksternal.', [
                'channel' => $log->channel,
                'delivery_log_id' => $log->id,
                'message' => mb_substr($e->getMessage(), 0, 160),
            ]);
        }
    }
}
