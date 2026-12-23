<?php

namespace App\Console\Commands;

use App\Services\Notifications\TelegramBotService;
use App\Services\Notifications\TelegramLinkService;
use Illuminate\Console\Command;
use Illuminate\Support\Sleep;
use Throwable;

class PollTelegramUpdates extends Command
{
    private const WAIT_SECONDS = 25;

    private const RETRY_SECONDS = 5;

    protected $signature = 'telegram:poll
                            {--once : Proses pesan yang sudah menunggu, lalu berhenti}
                            {--delete-webhook : Hapus webhook yang masih terpasang di bot sebelum mulai}';

    protected $description = 'Ambil pesan Start dari Telegram untuk menautkan akun, tanpa webhook atau alamat publik.';

    public function handle(TelegramBotService $bot, TelegramLinkService $links): int
    {
        if (!$bot->isConfigured()) {
            $this->error('Telegram belum dikonfigurasi. Periksa TELEGRAM_* di .env.');

            return self::FAILURE;
        }

        if (!$this->ensureNoWebhook($bot)) {
            return self::FAILURE;
        }

        $once = (bool) $this->option('once');
        $offset = null;

        if (!$once) {
            $this->info('Menunggu pesan dari Telegram. Tekan Ctrl+C untuk berhenti.');
        }

        while (true) {
            $response = $bot->getUpdates($offset, $once ? 0 : self::WAIT_SECONDS);

            if (!$response['ok']) {
                $this->error('Gagal mengambil pesan: ' . $response['error']);

                if ($response['status'] === 409) {
                    $this->line('Pastikan telegram:poll hanya berjalan satu kali dan webhook tidak terpasang.');
                }

                // Token salah atau bentrok tidak akan pulih dengan mencoba lagi.
                if ($once || in_array($response['status'], [401, 404, 409], true)) {
                    return self::FAILURE;
                }

                Sleep::for(self::RETRY_SECONDS)->seconds();

                continue;
            }

            foreach ($response['data'] as $update) {
                $offset = (int) $update['update_id'] + 1;
                $this->process($links, $update);
            }

            // Permintaan dengan offset baru menandai pesan sebelumnya selesai.
            if ($once && $response['data'] === []) {
                return self::SUCCESS;
            }
        }
    }

    private function ensureNoWebhook(TelegramBotService $bot): bool
    {
        $info = $bot->getWebhookInfo();

        if (!$info['ok']) {
            $this->error('Gagal memeriksa bot: ' . $info['error']);

            return false;
        }

        if (($info['data']['url'] ?? '') === '') {
            return true;
        }

        if (!$this->option('delete-webhook')) {
            $this->error('Bot masih memakai webhook, jadi pesan tidak bisa diambil dengan cara ini.');
            $this->line('Jalankan dengan --delete-webhook jika webhook itu sudah tidak dipakai.');

            return false;
        }

        $deleted = $bot->deleteWebhook();

        if (!$deleted['ok']) {
            $this->error('Gagal menghapus webhook: ' . $deleted['error']);

            return false;
        }

        $this->info('Webhook lama dihapus.');

        return true;
    }

    private function process(TelegramLinkService $links, array $update): void
    {
        $message = $update['message'] ?? null;

        if (!is_array($message)) {
            return;
        }

        try {
            $result = $links->handleMessage($message);
        } catch (Throwable $e) {
            // Satu pesan yang gagal tidak boleh menghentikan pesan lain.
            report($e);
            $this->error('Satu pesan gagal diproses. Lihat storage/logs.');

            return;
        }

        match ($result) {
            'linked' => $this->info('Akun Telegram berhasil ditautkan.'),
            'invalid' => $this->warn('Tautan tidak valid atau kedaluwarsa. Buat tautan baru dari halaman Profil.'),
            'chat_taken' => $this->warn('Chat Telegram sudah tertaut ke akun lain.'),
            default => null,
        };
    }
}
