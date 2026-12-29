<?php

return [
    // Tombol "Masuk sebagai ..." di halaman depan. Mati di produksi kecuali dinyalakan lewat SITUS_DEMO.
    'demo' => in_array(env('SITUS_DEMO'), [null, ''], true) ? env('APP_ENV') === 'local' : (bool) env('SITUS_DEMO'),

    // Password halaman /tim. Selama kosong, halaman itu tidak bisa dibuka siapa pun.
    'sandi' => (string) env('SITUS_SANDI', ''),

    // Batas ruang demo yang terbuka bersamaan, supaya disk server tidak penuh.
    'maks_ruang' => (int) env('SITUS_MAKS_RUANG', 200),

    // Diisi saat ruang demo dipakai: koneksi asli tempat data halaman depan disimpan.
    'koneksi' => null,
];
