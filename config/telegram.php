<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Telegram Bot
    |--------------------------------------------------------------------------
    | Token dan secret hanya dibaca dari environment dan tidak pernah
    | dikirim ke frontend maupun ditulis ke log.
    */
    'enabled' => (bool) env('TELEGRAM_ENABLED', false),
    'bot_token' => env('TELEGRAM_BOT_TOKEN'),
    'bot_username' => ltrim((string) env('TELEGRAM_BOT_USERNAME', ''), '@'),
    'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    'link_ttl_minutes' => (int) env('TELEGRAM_LINK_TTL_MINUTES', 10),
    'timeout' => (int) env('TELEGRAM_TIMEOUT', 10),
    'queue' => env('TELEGRAM_QUEUE', 'default'),
];
