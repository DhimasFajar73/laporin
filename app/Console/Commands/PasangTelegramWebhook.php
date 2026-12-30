<?php

namespace App\Console\Commands;

use App\Services\Notifications\TelegramBotService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PasangTelegramWebhook extends Command
{
    protected $signature = 'telegram:webhook
                            {--status : Tampilkan webhook yang terpasang tanpa mengubahnya}
                            {--delete : Hapus webhook dari bot}';

    protected $description = 'Pasang webhook Telegram ke APP_URL, untuk server yang punya alamat HTTPS publik.';

    public function handle(TelegramBotService $bot): int
    {
        if (!$bot->isConfigured()) {
            $this->error('Telegram belum dikonfigurasi. Isi TELEGRAM_ENABLED, TELEGRAM_BOT_TOKEN, dan TELEGRAM_BOT_USERNAME.');

            return self::FAILURE;
        }

        if ($this->option('status')) {
            return $this->status($bot);
        }

        if ($this->option('delete')) {
            $hasil = $bot->deleteWebhook();

            return $this->lapor($hasil, 'Webhook dihapus. telegram:poll bisa dipakai lagi.', 'Gagal menghapus webhook: ');
        }

        return $this->pasang($bot);
    }

    private function pasang(TelegramBotService $bot): int
    {
        $rahasia = trim((string) config('telegram.webhook_secret'));

        // Aturan secret_token dari Telegram. Tanpa kunci ini webhook menolak semua kiriman.
        if (!preg_match('/^[A-Za-z0-9_-]{1,256}$/', $rahasia)) {
            $this->error('TELEGRAM_WEBHOOK_SECRET kosong atau tidak valid. Pakai huruf, angka, _ dan - saja, maksimal 256 karakter.');

            return self::FAILURE;
        }

        $alamat = rtrim((string) config('app.url'), '/') . route('telegram.webhook', [], false);

        if (!str_starts_with($alamat, 'https://')) {
            $this->error('APP_URL harus alamat HTTPS publik. Di komputer lokal pakai telegram:poll.');

            return self::FAILURE;
        }

        return $this->lapor($bot->setWebhook($alamat, $rahasia), "Webhook terpasang: {$alamat}", 'Gagal memasang webhook: ');
    }

    private function status(TelegramBotService $bot): int
    {
        $info = $bot->getWebhookInfo();

        if (!$info['ok']) {
            $this->error('Gagal memeriksa bot: ' . $info['error']);

            return self::FAILURE;
        }

        $data = $info['data'];

        if (($data['url'] ?? '') === '') {
            $this->line('Webhook belum terpasang.');

            return self::SUCCESS;
        }

        $this->line('Webhook: ' . $data['url']);
        $this->line('Pesan menunggu: ' . (int) ($data['pending_update_count'] ?? 0));

        if (($data['last_error_message'] ?? '') !== '') {
            $waktu = Carbon::createFromTimestamp((int) ($data['last_error_date'] ?? 0), config('app.timezone'))->format('d-m-Y H:i');
            $this->warn("Error terakhir ({$waktu}): {$data['last_error_message']}");
        }

        return self::SUCCESS;
    }

    private function lapor(array $hasil, string $berhasil, string $gagal): int
    {
        if (!$hasil['ok']) {
            $this->error($gagal . $hasil['error']);

            return self::FAILURE;
        }

        $this->info($berhasil);

        return self::SUCCESS;
    }
}
