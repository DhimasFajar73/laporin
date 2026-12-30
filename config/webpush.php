<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Web Push (VAPID)
    |--------------------------------------------------------------------------
    | Private key dan subject hanya digunakan di backend. Public key boleh
    | dikirim ke browser melalui meta tag untuk membuat subscription.
    */
    'enabled' => (bool) env('WEBPUSH_ENABLED', false),
    'vapid' => [
        'subject' => env('WEBPUSH_VAPID_SUBJECT', env('APP_URL', 'http://localhost')),
        'public_key' => env('WEBPUSH_VAPID_PUBLIC_KEY'),
        'private_key' => env('WEBPUSH_VAPID_PRIVATE_KEY'),
    ],
    'timeout' => (int) env('WEBPUSH_TIMEOUT', 10),
    'queue' => env('WEBPUSH_QUEUE', 'default'),
    'ttl' => (int) env('WEBPUSH_TTL', 3600),
    'urgency' => env('WEBPUSH_URGENCY', 'normal'),
];
