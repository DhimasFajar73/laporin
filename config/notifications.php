<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Antrean Kanal Notifikasi Eksternal
    |--------------------------------------------------------------------------
    | Di produksi pengiriman Telegram/Web Push dijalankan setelah transaksi
    | database utama commit. Pada automated test (APP_ENV=testing) default
    | dimatikan agar job dengan queue sync dapat dieksekusi deterministik.
    */
    'dispatch_after_commit' => (bool) env(
        'NOTIFICATION_DISPATCH_AFTER_COMMIT',
        env('APP_ENV', 'production') !== 'testing'
    ),
];
