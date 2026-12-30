<?php

return [
    /*
     * Alamat proxy yang boleh memberi tahu alamat asli pengunjung dan bahwa ia memakai HTTPS.
     * Bawaannya hanya komputer yang sama (misalnya `php artisan https:lokal`). Isi '*' hanya di
     * hosting yang semua permintaannya pasti lewat proxy, karena selain itu pengunjung bisa memalsukannya.
     */
    'proxies' => env('TRUSTED_PROXIES') ?: '127.0.0.1,::1',
];
