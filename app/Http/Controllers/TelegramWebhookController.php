<?php

namespace App\Http\Controllers;

use App\Models\TelegramConnection;
use App\Models\TelegramLinkToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    public function handle(Request $request)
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

        $chat = $message['chat'] ?? null;

        // Hanya chat pribadi yang boleh menautkan akun.
        if (!is_array($chat) || ($chat['type'] ?? null) !== 'private') {
            return response()->json(['ok' => true]);
        }

        $rawChatId = $chat['id'] ?? null;
        $chatId = is_int($rawChatId) || is_string($rawChatId)
            ? trim((string) $rawChatId)
            : '';

        if (!preg_match('/^-?\d{1,20}$/', $chatId)) {
            return response()->json(['ok' => true]);
        }

        $text = trim((string) ($message['text'] ?? ''));

        if (!preg_match(
            '/^\/start(?:@[A-Za-z0-9_]+)?(?:\s+([A-Za-z0-9_-]{10,64}))?$/',
            $text,
            $matches
        )) {
            return response()->json(['ok' => true]);
        }

        $token = $matches[1] ?? '';

        if ($token === '') {
            return response()->json(['ok' => true]);
        }

        $username = $message['from']['username'] ?? null;
        $username = is_string($username) && trim($username) !== ''
            ? mb_substr(ltrim(trim($username), '@'), 0, 100)
            : null;

        $result = DB::transaction(function () use ($token, $chatId, $username) {
            $tokenRow = TelegramLinkToken::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if (
                !$tokenRow
                || $tokenRow->used_at !== null
                || $tokenRow->expires_at === null
                || $tokenRow->expires_at->lte(now())
            ) {
                return 'invalid';
            }

            $user = User::query()
                ->whereKey($tokenRow->id_user)
                ->where('status_aktif', true)
                ->first();

            if (!$user) {
                return 'invalid';
            }

            $connectionByChat = TelegramConnection::query()
                ->where('chat_id', $chatId)
                ->lockForUpdate()
                ->first();

            // Satu chat hanya boleh tertaut ke satu akun. Perpindahan akun
            // harus melalui disconnect oleh pemilik akun sebelumnya.
            if ($connectionByChat && (int) $connectionByChat->id_user !== (int) $user->id_user) {
                return 'chat_taken';
            }

            $connectionByUser = TelegramConnection::query()
                ->where('id_user', $user->id_user)
                ->lockForUpdate()
                ->first();

            TelegramLinkToken::query()
                ->whereKey($tokenRow->id)
                ->whereNull('used_at')
                ->update([
                    'used_at' => now(),
                    'used_chat_id' => $chatId,
                ]);

            if ($connectionByUser) {
                $connectionByUser->update([
                    'chat_id' => $chatId,
                    'username' => $username,
                    'connected_at' => now(),
                ]);
            } else {
                TelegramConnection::create([
                    'id_user' => $user->id_user,
                    'chat_id' => $chatId,
                    'username' => $username,
                    'connected_at' => now(),
                ]);
            }

            return 'linked';
        });

        if ($result === 'linked') {
            Log::info('Akun Telegram berhasil ditautkan.', [
                'chat_id' => $chatId,
            ]);
        } elseif ($result === 'chat_taken') {
            Log::warning('Chat Telegram sudah tertaut ke akun lain.');
        }

        // Selalu 200 untuk update yang sudah terautentikasi agar Telegram
        // tidak melakukan retry tanpa batas untuk token yang tidak valid.
        return response()->json(['ok' => true]);
    }
}
