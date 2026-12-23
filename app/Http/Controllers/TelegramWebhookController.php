<?php

namespace App\Http\Controllers;

use App\Services\Notifications\TelegramLinkService;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function handle(Request $request, TelegramLinkService $links)
    {
        $config = (array) config('telegram', []);
        $expectedSecret = trim((string) ($config['webhook_secret'] ?? ''));
        $providedSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        if (
            !($config['enabled'] ?? false)
            || $expectedSecret === ''
            || $providedSecret === ''
            || !hash_equals($expectedSecret, $providedSecret)
        ) {
            return response()->json(['ok' => false], 403);
        }

        $message = $request->input('message');

        if (!is_array($message)) {
            return response()->json(['ok' => true]);
        }

        $links->handleMessage($message);

        // Selalu 200 untuk update yang sudah terautentikasi agar Telegram
        // tidak melakukan retry tanpa batas untuk token yang tidak valid.
        return response()->json(['ok' => true]);
    }
}
