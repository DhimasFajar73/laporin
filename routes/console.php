<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Check Out Otomatis Operator
|--------------------------------------------------------------------------
| Berjalan tiap menit. Jika operator belum check out sampai toleransi
| 30 menit setelah shift selesai, sesi ditutup dan akses data mesin
| otomatis dicabut.
*/

Schedule::command('operator:auto-checkout')
    ->everyMinute()
    ->withoutOverlapping();

// User yang tanggal keluarnya sudah tiba menjadi Nonaktif tanpa menunggu ia login.
Schedule::command('user:nonaktifkan-keluar')
    ->hourly()
    ->withoutOverlapping();

// Ruang demo yang ditinggalkan, dan data halaman depan yang melewati 12 bulan (lihat Kebijakan privasi).
Schedule::command('situs:bersihkan')
    ->hourly()
    ->withoutOverlapping();
