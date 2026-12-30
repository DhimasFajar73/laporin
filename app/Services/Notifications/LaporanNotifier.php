<?php

namespace App\Services\Notifications;

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Models\WhatsAppNotification;
use App\Notifications\LaporanStatusNotification;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class LaporanNotifier
{
    public function __construct(
        protected NotificationDeliveryService $delivery
    ) {}

    /**
     * Kirim notifikasi database (kanal utama) dan antrekan kanal eksternal
     * opsional (WhatsApp, Telegram, Web Push) secara terisolasi.
     */
    public function notify(
        User $user,
        LaporanKerusakan $laporan,
        string $message,
        ?string $eventKey = null
    ): void {
        // User nonaktif atau yang sudah lewat tanggal keluar tidak dikabari.
        if (!$user->isActive()) {
            return;
        }

        // Kanal utama: database notification (queued, tidak bergantung kanal eksternal).
        $user->notify(new LaporanStatusNotification($laporan, $message));

        // Kegagalan integrasi WhatsApp (konfigurasi, database, antrean) tidak
        // boleh menggagalkan alur laporan utama.
        try {
            $this->queueWhatsApp($user, $laporan, $message, $eventKey);
        } catch (Throwable $e) {
            Log::warning('Gagal menyiapkan notifikasi WhatsApp.', [
                'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
                'id_user' => $user->id_user,
                'message' => $e->getMessage(),
            ]);
        }

        // Telegram opsional: hanya untuk pengguna yang sudah menautkan akun.
        try {
            $this->delivery->queueTelegram($user, $laporan, $message, $eventKey);
        } catch (Throwable $e) {
            Log::warning('Gagal menyiapkan notifikasi Telegram.', [
                'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
                'id_user' => $user->id_user,
                'message' => $e->getMessage(),
            ]);
        }

        // Web Push opsional: hanya untuk subscription milik pengguna ini.
        try {
            $this->delivery->queueWebPush($user, $laporan, $message, $eventKey);
        } catch (Throwable $e) {
            Log::warning('Gagal menyiapkan notifikasi Web Push.', [
                'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
                'id_user' => $user->id_user,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /** Kabari Leader untuk semua laporan yang sedang dikerjakan user yang baru saja berhenti menjadi teknisi. */
    public function teknisiBerhenti(User $teknisi): void
    {
        LaporanKerusakan::query()
            ->where('id_teknisi_aktif', $teknisi->id_user)
            ->whereIn('status_laporan', LaporanKerusakan::STATUS_DIKERJAKAN)
            ->get()
            ->each(fn (LaporanKerusakan $laporan) => $this->mintaTeknisiBaru($laporan));
    }

    /** Hanya Leader di line laporan, karena hanya mereka yang bisa mengalihkannya. */
    public function mintaTeknisiBaru(LaporanKerusakan $laporan): void
    {
        $this->notifyLineLeaders(
            $laporan,
            "Teknisi {$laporan->teknisiAktif?->nama_user} tidak bisa melanjutkan laporan {$laporan->nomor_tiket}. Alihkan ke teknisi lain.",
            'teknisi_berhenti:' . Str::ulid(),
            hanyaLine: true
        );
    }

    public function notifyLineLeaders(
        LaporanKerusakan $laporan,
        string $message,
        string $eventKey,
        bool $hanyaLine = false
    ): void {
        $today = now()->toDateString();

        // Token hak_akses role dapat berupa nama profil (mis. leader_area)
        // atau daftar permission langsung. Karena itu permission diverifikasi
        // melalui User::hasPermission() setelah role di-eager-load.
        $leaderUsers = User::with('role')
            ->where('status_aktif', true)
            ->whereHas('leaderLines', function ($q) use ($laporan, $today) {
                $q->where('id_line_produksi', $laporan->id_line_produksi)
                    ->where(function ($q2) use ($today) {
                        $q2->whereNull('tanggal_bergabung')
                            ->orWhereDate('tanggal_bergabung', '<=', $today);
                    })
                    ->where(function ($q2) use ($today) {
                        $q2->whereNull('tanggal_berakhir')
                            ->orWhereDate('tanggal_berakhir', '>=', $today);
                    });
            })
            ->get()
            ->filter(fn (User $leader) => $leader->hasPermission('laporan.verify'))
            ->values();

        if ($leaderUsers->isEmpty() && !$hanyaLine) {
            $leaderUsers = User::with('role')
                ->where('status_aktif', true)
                ->get()
                ->filter(fn (User $leader) => $leader->hasPermission('laporan.verify'))
                ->values();
        }

        foreach ($leaderUsers as $leader) {
            $this->notify($leader, $laporan, $message, $eventKey);
        }
    }

    /** Kabari hanya Leader yang memang bisa menutup laporan ini. */
    public function notifyFinalVerifiers(
        LaporanKerusakan $laporan,
        string $message,
        string $eventKey
    ): void {
        User::with('role')
            ->where('status_aktif', true)
            ->get()
            ->filter(fn (User $user) => $user->hasPermission('laporan.verify')
                && $user->hasPermission('laporan.final_verify')
                && $laporan->bisaDiverifikasiAkhirOleh($user))
            ->each(fn (User $user) => $this->notify($user, $laporan, $message, $eventKey));
    }

    public function queueWhatsApp(
        User $user,
        LaporanKerusakan $laporan,
        string $message,
        ?string $eventKey = null
    ): ?WhatsAppNotification {
        // Jika gateway belum dikonfigurasi, jangan buat antrean/log agar
        // tabel tidak dipenuhi status "skipped" dan tidak ada klaim terkirim.
        if (!app(WhatsAppService::class)->isConfigured()) {
            return null;
        }

        $target = WhatsAppService::normalizePhone($user->nomor_telepon ?? null);

        if ($target === null) {
            return null;
        }

        $suffix = $eventKey !== null && trim($eventKey) !== ''
            ? trim($eventKey)
            : 'msg:' . sha1($message);

        $key = 'laporan:' . $laporan->id_laporan_kerusakan
            . ':user:' . $user->id_user
            . ':' . $suffix;

        // event_key unik menjadi idempotency guard: pemanggilan ganda
        // (termasuk balapan) untuk event yang sama tidak membuat job baru.
        $log = WhatsAppNotification::query()->createOrFirst(
            ['event_key' => $key],
            [
                'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
                'id_user' => $user->id_user,
                'target' => $target,
                'message' => $message,
                'status' => 'pending',
            ]
        );

        if ($log->wasRecentlyCreated) {
            try {
                SendWhatsAppNotificationJob::dispatch($log->id_whatsapp_notification);
            } catch (Throwable $e) {
                // Kegagalan WhatsApp tidak boleh menggagalkan alur laporan.
                Log::warning('Gagal mengantrekan notifikasi WhatsApp.', [
                    'whatsapp_notification_id' => $log->id_whatsapp_notification,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $log->fresh();
    }
}
