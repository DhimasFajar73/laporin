<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\CeoLaporanController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GedungController;
use App\Http\Controllers\LeaderLaporanController;
use App\Http\Controllers\LeaderProduksiController;
use App\Http\Controllers\LaporanKerusakanController;
use App\Http\Controllers\LineProduksiController;
use App\Http\Controllers\MesinController;
use App\Http\Controllers\MesinImportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OperatorCheckInController;
use App\Http\Controllers\OperatorMachineDataController;
use App\Http\Controllers\OperatorMachineUsageController;
use App\Http\Controllers\PasswordConfirmController;
use App\Http\Controllers\PengaturanNikController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\RealtimeDashboardController;
use App\Http\Controllers\RekapProduksiController;
use App\Http\Controllers\RiwayatKerusakanMesinController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\SitusController;
use App\Http\Controllers\System\AuditLogController;
use App\Http\Controllers\TeknisiLaporanController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserImportController;
use App\Http\Controllers\WebPushController;
use App\Http\Controllers\ShiftRotationController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| QR Code — Route Publik
|--------------------------------------------------------------------------
*/

Route::get('/qr/{token}', [QrController::class, 'handle'])
    ->where('token', '[A-Za-z0-9-]{1,64}')
    ->name('qr.handle');


/*
|--------------------------------------------------------------------------
| Telegram Bot Webhook (publik, diverifikasi via secret header)
|--------------------------------------------------------------------------
*/

Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])
    ->name('telegram.webhook');


/*
|--------------------------------------------------------------------------
| Public — Landing Page
|--------------------------------------------------------------------------
*/

Route::get('/', [SitusController::class, 'index'])->name('landing');
Route::view('/privasi', 'situs.privasi')->name('situs.privasi');
Route::get('/sitemap.xml', [SitusController::class, 'peta'])->name('situs.peta');
Route::post('/mampir', [SitusController::class, 'mampir'])->middleware('throttle:30,1,mampir')->name('situs.mampir');
Route::post('/kontak', [SitusController::class, 'kontak'])->middleware('throttle:5,1,kontak')->name('situs.kontak');
Route::post('/masukan', [SitusController::class, 'masukan'])->middleware('throttle:6,1,masukan')->name('situs.masukan');

// Demo: tiap pengunjung bekerja di ruangnya sendiri (App\Http\Middleware\RuangDemo).
Route::get('/demo/langkah', [SitusController::class, 'langkah'])->name('demo.langkah');
Route::post('/demo/keluar', [SitusController::class, 'keluar'])->name('demo.keluar');
Route::post('/demo/{peran}', [SitusController::class, 'mulai'])->middleware('throttle:20,1,demo')->name('demo.mulai');

// Permintaan demo dan masukan, hanya untuk tim LaporIN (SITUS_SANDI).
Route::get('/tim', [SitusController::class, 'tim'])->name('situs.tim');
Route::post('/tim/masuk', [SitusController::class, 'timMasuk'])->middleware('throttle:5,1,tim')->name('situs.tim.masuk');
Route::post('/tim/keluar', [SitusController::class, 'timKeluar'])->name('situs.tim.keluar');
Route::get('/tim/ekspor', [SitusController::class, 'timEkspor'])->name('situs.tim.ekspor');


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.store');

    Route::get('/lupa-password', [ForgotPasswordController::class, 'show'])
        ->name('password.forgot');

    Route::post('/lupa-password', [ForgotPasswordController::class, 'store'])
        ->name('password.forgot.store');

});


/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
| Logout dipisahkan agar user nonaktif tetap bisa keluar dari sesi.
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

});


/*
|--------------------------------------------------------------------------
| Authenticated User
|--------------------------------------------------------------------------
| Semua halaman internal wajib melewati:
| 1. auth   : memastikan user sudah login
| 2. access : memeriksa tanggal keluar, status aktif, dan permission
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'access'])->group(function () {


    /*
    |--------------------------------------------------------------------------
    | Konfirmasi Password (Re-authentication)
    |--------------------------------------------------------------------------
    */

    // Hanya dipakai popup di resources/js/sandi.js.
    Route::post('/password/confirm', [PasswordConfirmController::class, 'confirm'])
        ->name('password.confirm');


    /*
    |--------------------------------------------------------------------------
    | Notifikasi
    |--------------------------------------------------------------------------
    */

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])
        ->name('notifications.mark-all-read');

    Route::get('/notifications/laporan/{laporan}', [NotificationController::class, 'laporan'])
        ->whereNumber('laporan')
        ->name('notifications.laporan');

    Route::post('/notifications/{id}/dibaca', [NotificationController::class, 'markRead'])
        ->name('notifications.mark-read');

    Route::get('/notifications/{id}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');


    /*
    |--------------------------------------------------------------------------
    | Pesan (Chat)
    |--------------------------------------------------------------------------
    | Tersedia untuk semua user aktif. Isi percakapan hanya dapat dibuka oleh
    | pesertanya; pemeriksaan dilakukan di ChatController.
    */

    Route::prefix('pesan')
        ->name('chat.')
        ->group(function () {
            Route::get('/', [ChatController::class, 'index'])
                ->name('index');

            Route::get('/kontak', [ChatController::class, 'contacts'])
                ->name('contacts');

            Route::get('/belum-dibaca', [ChatController::class, 'unread'])
                ->name('unread');

            Route::get('/percakapan', [ChatController::class, 'conversations'])
                ->name('conversations');

            Route::post('/percakapan', [ChatController::class, 'store'])
                ->name('store')
                ->middleware('throttle:20,1,chat-store');

            Route::get('/cari', [ChatController::class, 'search'])
                ->name('search')
                ->middleware('throttle:60,1,chat-search');

            Route::get('/laporan', [ChatController::class, 'reports'])
                ->name('reports')
                ->middleware('throttle:60,1,chat-reports');

            Route::get('/tiket/{nomor}', [ChatController::class, 'ticket'])
                ->where('nomor', 'LPN-[0-9]{14}-[A-Z0-9]{3}')
                ->name('ticket');

            Route::put('/percakapan/{conversation}/sematan', [ChatController::class, 'pin'])
                ->whereNumber('conversation')
                ->name('pin');

            Route::put('/percakapan/{conversation}/bisu', [ChatController::class, 'mute'])
                ->whereNumber('conversation')
                ->name('mute');

            Route::delete('/percakapan/{conversation}', [ChatController::class, 'clear'])
                ->whereNumber('conversation')
                ->name('clear');

            Route::get('/percakapan/{conversation}/pesan', [ChatController::class, 'messages'])
                ->whereNumber('conversation')
                ->name('messages');

            Route::post('/percakapan/{conversation}/pesan', [ChatController::class, 'send'])
                ->whereNumber('conversation')
                ->name('send')
                ->middleware('throttle:60,1,chat-send');

            Route::post('/percakapan/{conversation}/mengetik', [ChatController::class, 'typing'])
                ->whereNumber('conversation')
                ->name('typing')
                ->middleware('throttle:60,1,chat-typing');

            Route::post('/percakapan/{conversation}/baca', [ChatController::class, 'markRead'])
                ->whereNumber('conversation')
                ->name('read');

            Route::put('/pesan/{message}', [ChatController::class, 'updateMessage'])
                ->whereNumber('message')
                ->name('message.update')
                ->middleware('throttle:60,1,chat-edit');

            Route::delete('/pesan/{message}', [ChatController::class, 'destroyMessage'])
                ->whereNumber('message')
                ->name('message.destroy');

            Route::get('/percakapan/{conversation}/anggota', [ChatController::class, 'members'])
                ->whereNumber('conversation')
                ->name('members');

            Route::post('/percakapan/{conversation}/anggota', [ChatController::class, 'addMembers'])
                ->whereNumber('conversation')
                ->name('members.store');

            Route::delete('/percakapan/{conversation}/anggota/{user}', [ChatController::class, 'removeMember'])
                ->whereNumber(['conversation', 'user'])
                ->name('members.destroy');

            Route::get('/lampiran/{attachment}', [ChatController::class, 'attachment'])
                ->whereNumber('attachment')
                ->name('attachment');
        });


    /*
    |--------------------------------------------------------------------------
    | QR Code — Scanner Page & Manual Input
    |--------------------------------------------------------------------------
    */

    Route::get('/scan', [QrController::class, 'scanPage'])
        ->name('qr.scan');

    Route::post('/qr-manual', [QrController::class, 'handleManual'])
        ->name('qr.handle.manual');


    /*
    |--------------------------------------------------------------------------
    | Ganti Password
    |--------------------------------------------------------------------------
    */

    Route::get('/profile/password', [UserController::class, 'showChangePassword'])
        ->name('profile.password');

    Route::post('/profile/password', [UserController::class, 'changePassword'])
        ->name('profile.password.update');


    /*
    |--------------------------------------------------------------------------
    | Profil (Foto + Data Diri)
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::put('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::post('/profile/foto', [ProfileController::class, 'updateFoto'])
        ->name('profile.foto.update');

    Route::delete('/profile/foto', [ProfileController::class, 'hapusFoto'])
        ->name('profile.foto.delete');


    /*
    |--------------------------------------------------------------------------
    | Kanal Notifikasi Tambahan (Telegram & Web Push)
    |--------------------------------------------------------------------------
    */

    Route::post('/profile/telegram/link', [TelegramController::class, 'createLink'])
        ->name('profile.telegram.link');

    Route::get('/profile/telegram/status', [TelegramController::class, 'status'])
        ->name('profile.telegram.status');

    Route::delete('/profile/telegram', [TelegramController::class, 'disconnect'])
        ->name('profile.telegram.disconnect');

    Route::get('/profile/web-push/subscriptions', [WebPushController::class, 'index'])
        ->name('profile.webpush.index');

    Route::post('/profile/web-push/subscriptions', [WebPushController::class, 'store'])
        ->name('profile.webpush.store');

    Route::delete('/profile/web-push/subscriptions/{subscription}', [WebPushController::class, 'destroy'])
        ->whereNumber('subscription')
        ->name('profile.webpush.destroy');


    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard')
        ->middleware('access:dashboard.view');

    Route::get('/dashboard/realtime', RealtimeDashboardController::class)
        ->name('dashboard.realtime')
        ->middleware('access:dashboard.analytics');


    /*
    |--------------------------------------------------------------------------
    | Jadwal Rotasi Saya (user)
    |--------------------------------------------------------------------------
    */

    Route::get('/jadwal-saya', [ShiftRotationController::class, 'jadwalSaya'])
        ->name('shift-rotation.saya');


    /*
    |--------------------------------------------------------------------------
    | Operator: Check In / Check Out & Data Mesin per Jam
    |--------------------------------------------------------------------------
    */

    Route::middleware('access:operator.checkin')->group(function () {
        Route::get('/operator/check-in', [OperatorCheckInController::class, 'index'])
            ->name('operator.checkin.index');

        Route::post('/operator/check-in', [OperatorCheckInController::class, 'checkIn'])
            ->name('operator.checkin.store');

        Route::get('/operator/check-in/lookup/{token}', [OperatorCheckInController::class, 'lookupQr'])
            ->where('token', '[A-Za-z0-9-]{1,64}')
            ->name('operator.checkin.lookup');

        Route::post('/operator/check-out', [OperatorCheckInController::class, 'checkOut'])
            ->name('operator.checkin.checkout');
    });

    Route::middleware([
        'access:operator.machine_data',
        'operator.session',
    ])->group(function () {
        Route::get('/operator/data-mesin', [OperatorMachineDataController::class, 'index'])
            ->name('operator.machine-data.index');

        Route::post('/operator/data-mesin', [OperatorMachineDataController::class, 'store'])
            ->name('operator.machine-data.store');

        Route::get('/operator/data-mesin/{dataMesin}/edit', [OperatorMachineDataController::class, 'edit'])
            ->name('operator.machine-data.edit');

        Route::put('/operator/data-mesin/{dataMesin}', [OperatorMachineDataController::class, 'update'])
            ->name('operator.machine-data.update');
    });

    /*
    | Penggunaan mesin tetap dapat dibuka tanpa sesi aktif agar operator
    | bisa melihat riwayat sesinya.
    */
    Route::middleware('access:operator.machine_data')->group(function () {
        Route::get('/operator/penggunaan-mesin', [OperatorMachineUsageController::class, 'index'])
            ->name('operator.machine-usage.index');

        Route::get('/operator/penggunaan-mesin/{sesi}', [OperatorMachineUsageController::class, 'show'])
            ->whereNumber('sesi')
            ->name('operator.machine-usage.show');
    });


    /*
    |--------------------------------------------------------------------------
    | Laporan Operator
    |--------------------------------------------------------------------------
    */

    Route::get('/laporan', [LaporanKerusakanController::class, 'index'])
        ->name('laporan.index')
        ->middleware('access:laporan.history');

    Route::get('/laporan/buat', [LaporanKerusakanController::class, 'create'])
        ->name('laporan.create')
        ->middleware('access:laporan.create');

    Route::post('/laporan', [LaporanKerusakanController::class, 'store'])
        ->name('laporan.store')
        ->middleware('access:laporan.create');

    Route::get('/laporan/{laporan}/edit', [LaporanKerusakanController::class, 'edit'])
        ->name('laporan.edit')
        ->middleware('access:laporan.history');

    Route::put('/laporan/{laporan}', [LaporanKerusakanController::class, 'update'])
        ->name('laporan.update')
        ->middleware('access:laporan.history');

    Route::get('/laporan/{laporan}', [LaporanKerusakanController::class, 'show'])
        ->name('laporan.show')
        ->middleware('access:laporan.history,laporan.verify,laporan.queue,dashboard.analytics');

    Route::get('/laporan/{laporan}/lampiran/{lampiran}', [LaporanKerusakanController::class, 'lampiran'])
        ->name('laporan.lampiran')
        ->middleware('access:laporan.history,laporan.verify,laporan.queue,dashboard.analytics');


    /*
    |--------------------------------------------------------------------------
    | Leader Area
    |--------------------------------------------------------------------------
    */

    Route::prefix('leader')
        ->name('leader.')
        ->group(function () {

            // Import hasil produksi harian untuk mesin di line Leader; satu kali import bisa dibatalkan sekaligus.
            Route::prefix('produksi/import')
                ->name('produksi.import.')
                ->controller(RekapProduksiController::class)
                ->middleware('access:laporan.verify')
                ->group(function () {
                    Route::get('/', 'create')->name('create');
                    Route::get('/contoh', 'contoh')->name('contoh');
                    Route::post('/baca', 'baca')->name('baca');
                    Route::post('/periksa', 'periksa')->name('periksa');
                    Route::post('/simpan', 'simpan')->name('simpan');
                    Route::delete('/{kode}', 'destroy')->whereUuid('kode')->name('destroy');
                });

            // Rekap hasil produksi pada line penempatan aktif Leader.
            Route::get('/produksi', [LeaderProduksiController::class, 'index'])
                ->name('produksi.index')
                ->middleware('access:laporan.verify');

            Route::get('/produksi/export', [LeaderProduksiController::class, 'export'])
                ->name('produksi.export')
                ->middleware('access:laporan.verify');

            // Daftar laporan pada line penempatan aktif Leader.
            Route::get('/laporan', [LeaderLaporanController::class, 'index'])
                ->name('laporan.index')
                ->middleware('access:laporan.verify');

            // Verifikasi awal.
            Route::post('/laporan/{laporan}/verifikasi', [LeaderLaporanController::class, 'verify'])
                ->name('laporan.verify')
                ->middleware('access:laporan.verify');

            // Verifikasi akhir.
            Route::post('/laporan/{laporan}/verifikasi-selesai', [LeaderLaporanController::class, 'finalVerify'])
                ->name('laporan.finalVerify')
                ->middleware('access:laporan.final_verify');

            // Form pengalihan teknisi.
            Route::get('/laporan/{laporan}/handover', [LeaderLaporanController::class, 'handoverForm'])
                ->name('laporan.handover.form')
                ->middleware('access:laporan.verify');

            // Proses pengalihan teknisi.
            Route::post('/laporan/{laporan}/handover', [LeaderLaporanController::class, 'handover'])
                ->name('laporan.handover')
                ->middleware('access:laporan.verify');

            // Perubahan urgensi.
            Route::put('/laporan/{laporan}/urgensi', [LeaderLaporanController::class, 'updateUrgency'])
                ->name('laporan.urgency.update')
                ->middleware('access:laporan.verify');

            // Detail laporan Leader.
            Route::get('/laporan/{laporan}', [LaporanKerusakanController::class, 'show'])
                ->name('laporan.show')
                ->middleware('access:laporan.verify,laporan.final_verify');

            // Riwayat verifikasi Leader.
            Route::get('/riwayat-verifikasi', [LeaderLaporanController::class, 'history'])
                ->name('laporan.history')
                ->middleware('access:laporan.verify');

            // Daftar laporan untuk pengalihan teknisi.
            Route::get('/pengalihan-teknisi', [LeaderLaporanController::class, 'handoverIndex'])
                ->name('laporan.handover.index')
                ->middleware('access:laporan.verify');
        });


    /*
    |--------------------------------------------------------------------------
    | Teknisi
    |--------------------------------------------------------------------------
    */

    Route::prefix('teknisi')
        ->name('teknisi.')
        ->group(function () {

            Route::get('/laporan', [TeknisiLaporanController::class, 'index'])
                ->name('laporan.index')
                ->middleware('access:laporan.queue');

            Route::post('/laporan/{laporan}/ambil', [TeknisiLaporanController::class, 'take'])
                ->name('laporan.take')
                ->middleware('access:laporan.repair');

            Route::post('/laporan/{laporan}/update', [TeknisiLaporanController::class, 'update'])
                ->name('laporan.update')
                ->middleware('access:laporan.repair');

            Route::get('/laporan/{laporan}', [LaporanKerusakanController::class, 'show'])
                ->name('laporan.show')
                ->middleware('access:laporan.queue,laporan.repair');
        });


    /*
    |--------------------------------------------------------------------------
    | CEO / Supervisor
    |--------------------------------------------------------------------------
    */

    Route::prefix('ceo')
        ->name('ceo.')
        ->middleware('access:dashboard.analytics')
        ->group(function () {

            Route::get('/laporan', [CeoLaporanController::class, 'index'])
                ->name('laporan.index');

            Route::get('/laporan-export/pdf', [CeoLaporanController::class, 'exportPdf'])
                ->name('laporan.export.pdf');

            Route::get('/laporan-export/excel', [CeoLaporanController::class, 'exportExcel'])
                ->name('laporan.export.excel');

            Route::get('/laporan/riwayat', [CeoLaporanController::class, 'history'])
                ->name('laporan.history');

            Route::get('/laporan/{laporan}', [CeoLaporanController::class, 'show'])
                ->name('laporan.show');
        });


    /*
    |--------------------------------------------------------------------------
    | Master Data
    |--------------------------------------------------------------------------
    */

    Route::prefix('master')
        ->name('master.')
        ->group(function () {


            /*
            |--------------------------------------------------------------------------
            | Users
            |--------------------------------------------------------------------------
            */

            Route::get('/users', [UserController::class, 'index'])
                ->name('users.index')
                ->middleware('access:user.read');

            Route::get('/users/create', [UserController::class, 'create'])
                ->name('users.create')
                ->middleware('access:user.create');

            Route::post('/users', [UserController::class, 'store'])
                ->name('users.store')
                ->middleware(['access:user.create', 'password.confirm']);

            Route::get('/users/export', [UserController::class, 'exportExcel'])
                ->name('users.export')
                ->middleware('access:user.read');

            // Import Excel, termasuk melengkapi baris yang gagal.
            Route::get('/users/import', [UserImportController::class, 'create'])
                ->name('users.import.create')
                ->middleware('access:user.update');

            Route::post('/users/import', [UserImportController::class, 'store'])
                ->name('users.import')
                ->middleware(['access:user.update', 'password.confirm']);

            Route::get('/users/import/contoh', [UserImportController::class, 'contoh'])
                ->name('users.import.contoh')
                ->middleware('access:user.update');

            Route::post('/users/import/baca', [UserImportController::class, 'baca'])
                ->name('users.import.baca')
                ->middleware('access:user.update');

            Route::post('/users/import/periksa', [UserImportController::class, 'periksa'])
                ->name('users.import.periksa')
                ->middleware('access:user.update');

            Route::post('/users/import/simpan', [UserImportController::class, 'simpan'])
                ->name('users.import.simpan')
                ->middleware(['access:user.update', 'password.confirm']);

            Route::post('/users/import/lengkapi', [UserImportController::class, 'lengkapi'])
                ->name('users.import.lengkapi')
                ->middleware(['access:user.update', 'password.confirm']);

            Route::delete('/users/import/{tertunda}', [UserImportController::class, 'destroy'])
                ->whereNumber('tertunda')
                ->name('users.import.destroy')
                ->middleware('access:user.update');

            Route::post('/users/temporary-passwords/clear', [UserController::class, 'clearTemporaryPasswords'])
                ->name('users.temporary-passwords.clear')
                ->middleware('access:user.update');

            // Halaman arsip user.
            Route::get('/users/arsip', [UserController::class, 'arsip'])
                ->name('users.arsip')
                ->middleware('access:user.read');

            // Arsipkan user.
            Route::delete('/users/{user}', [UserController::class, 'destroy'])
                ->name('users.destroy')
                ->middleware(['access:user.update', 'password.confirm']);

            // Kembalikan user dari arsip.
            Route::put('/users/{id}/restore', [UserController::class, 'restore'])
                ->name('users.restore')
                ->middleware('access:user.update');

            Route::get('/users/{user}/edit', [UserController::class, 'edit'])
                ->name('users.edit')
                ->middleware('access:user.update');

            Route::put('/users/{user}', [UserController::class, 'update'])
                ->name('users.update')
                ->middleware('access:user.update');

            // Penempatan.
            Route::post('/users/{user}/penempatan', [UserController::class, 'assignPenempatan'])
                ->name('users.penempatan.store')
                ->middleware('access:user.update');

            Route::put('/users/{user}/penempatan/{penempatan}', [UserController::class, 'updatePenempatan'])
                ->name('users.penempatan.update')
                ->middleware('access:user.update');

            Route::delete('/users/{user}/penempatan/{penempatan}', [UserController::class, 'removePenempatan'])
                ->name('users.penempatan.destroy')
                ->middleware('access:user.update');

            Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
                ->name('users.reset-password')
                ->middleware(['access:user.update', 'password.confirm']);


            /*
            |--------------------------------------------------------------------------
            | Pengaturan NIK
            |--------------------------------------------------------------------------
            */

            Route::get('/pengaturan-nik', [PengaturanNikController::class, 'index'])
                ->name('pengaturan-nik.index')
                ->middleware('access:user.update');

            Route::get('/pengaturan-nik/pratinjau', [PengaturanNikController::class, 'pratinjau'])
                ->name('pengaturan-nik.pratinjau')
                ->middleware('access:user.update');

            Route::put('/pengaturan-nik', [PengaturanNikController::class, 'update'])
                ->name('pengaturan-nik.update')
                ->middleware('access:user.update');


            /*
            |--------------------------------------------------------------------------
            | Roles & Hak Akses
            |--------------------------------------------------------------------------
            */

            Route::get('/roles', [RoleController::class, 'index'])
                ->name('roles.index')
                ->middleware('access:role.read');

            Route::get('/roles/create', [RoleController::class, 'create'])
                ->name('roles.create')
                ->middleware('access:role.create');

            Route::post('/roles', [RoleController::class, 'store'])
                ->name('roles.store')
                ->middleware(['access:role.create', 'password.confirm']);

            Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])
                ->name('roles.edit')
                ->middleware('access:role.update');

            Route::put('/roles/{role}', [RoleController::class, 'update'])
                ->name('roles.update')
                ->middleware('access:role.update');

            Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
                ->name('roles.destroy')
                ->middleware(['access:role.delete', 'password.confirm']);


            /*
            |--------------------------------------------------------------------------
            | Gedung
            |--------------------------------------------------------------------------
            */

            Route::get('/gedung', [GedungController::class, 'index'])
                ->name('gedung.index')
                ->middleware('access:gedung.read');

            Route::get('/gedung/create', [GedungController::class, 'create'])
                ->name('gedung.create')
                ->middleware('access:gedung.create');

            Route::post('/gedung', [GedungController::class, 'store'])
                ->name('gedung.store')
                ->middleware('access:gedung.create');

            Route::put('/gedung/{gedung}', [GedungController::class, 'update'])
                ->name('gedung.update')
                ->middleware('access:gedung.update');

            Route::delete('/gedung/{gedung}', [GedungController::class, 'destroy'])
                ->name('gedung.destroy')
                ->middleware('access:gedung.delete');


            /*
            |--------------------------------------------------------------------------
            | Line Produksi
            |--------------------------------------------------------------------------
            */

            Route::get('/line', [LineProduksiController::class, 'index'])
                ->name('line.index')
                ->middleware('access:line.read');

            Route::get('/line/create', [LineProduksiController::class, 'create'])
                ->name('line.create')
                ->middleware('access:line.create');

            Route::post('/line', [LineProduksiController::class, 'store'])
                ->name('line.store')
                ->middleware('access:line.create');

            Route::put('/line/{line}', [LineProduksiController::class, 'update'])
                ->name('line.update')
                ->middleware('access:line.update');

            Route::delete('/line/{line}', [LineProduksiController::class, 'destroy'])
                ->name('line.destroy')
                ->middleware('access:line.delete');


            /*
            |--------------------------------------------------------------------------
            | Shift
            |--------------------------------------------------------------------------
            */

            Route::get('/shifts', [ShiftController::class, 'index'])
                ->name('shifts.index')
                ->middleware('access:shift.read');

            Route::get('/shifts/create', [ShiftController::class, 'create'])
                ->name('shifts.create')
                ->middleware('access:shift.create');

            Route::post('/shifts', [ShiftController::class, 'store'])
                ->name('shifts.store')
                ->middleware('access:shift.create');

            Route::put('/shifts/{shift}', [ShiftController::class, 'update'])
                ->name('shifts.update')
                ->middleware('access:shift.update');

            Route::delete('/shifts/{shift}', [ShiftController::class, 'destroy'])
                ->name('shifts.destroy')
                ->middleware('access:shift.delete');


            /*
            |--------------------------------------------------------------------------
            | Rotasi Shift
            |--------------------------------------------------------------------------
            */

            Route::get('/shift-rotation', [ShiftRotationController::class, 'index'])
                ->name('shift-rotation.index')
                ->middleware('access:shift_rotation.read');

            Route::post('/shift-rotation', [ShiftRotationController::class, 'store'])
                ->name('shift-rotation.store')
                ->middleware('access:shift_rotation.create');

            Route::get('/shift-rotation/create', [ShiftRotationController::class, 'create'])
                ->name('shift-rotation.create')
                ->middleware('access:shift_rotation.create');

            Route::get('/shift-rotation/{jadwal}/edit', [ShiftRotationController::class, 'edit'])
                ->name('shift-rotation.edit')
                ->middleware('access:shift_rotation.update');

            Route::put('/shift-rotation/{jadwal}', [ShiftRotationController::class, 'update'])
                ->name('shift-rotation.update')
                ->middleware('access:shift_rotation.update');

            Route::delete('/shift-rotation/{jadwal}', [ShiftRotationController::class, 'destroy'])
                ->name('shift-rotation.destroy')
                ->middleware('access:shift_rotation.delete');

            Route::get('/shift-rotation/{jadwal}/anggota', [
                ShiftRotationController::class,
                'anggota',
            ])
                ->name('shift-rotation.anggota')
                ->middleware('access:shift_rotation.read');

            Route::post('/shift-rotation/{jadwal}/anggota', [
                ShiftRotationController::class,
                'simpanAnggota',
            ])
                ->name('shift-rotation.anggota.store')
                ->middleware('access:shift_rotation.assign');

            Route::delete('/shift-rotation/{jadwal}/anggota/{anggota}', [
                ShiftRotationController::class,
                'hapusAnggota',
            ])
                ->name('shift-rotation.anggota.destroy')
                ->middleware('access:shift_rotation.assign');


            /*
            |--------------------------------------------------------------------------
            | Kalender Jadwal Rotasi (admin)
            |--------------------------------------------------------------------------
            */

            Route::get('/kalender-jadwal', [
                ShiftRotationController::class,
                'kalenderJadwal',
            ])
                ->name('kalender-jadwal.index')
                ->middleware('access:shift_rotation.read');

        });


    /*
    |--------------------------------------------------------------------------
    | Mesin
    |--------------------------------------------------------------------------
    */

    Route::get('/mesin', [MesinController::class, 'index'])
        ->name('mesin.index')
        ->middleware('access:mesin.read');

    Route::get('/mesin/create', [MesinController::class, 'create'])
        ->name('mesin.create')
        ->middleware('access:mesin.create');

    Route::post('/mesin', [MesinController::class, 'store'])
        ->name('mesin.store')
        ->middleware('access:mesin.create');

    Route::get('/mesin/export', [MesinController::class, 'export'])
        ->name('mesin.export')
        ->middleware('access:mesin.read');

    // Import dari file atau hasil tempel: dibaca, diperiksa, baru disimpan.
    Route::prefix('mesin/import')
        ->name('mesin.import.')
        ->controller(MesinImportController::class)
        ->middleware('access:mesin.create')
        ->group(function () {
            Route::get('/', 'create')->name('create');
            Route::get('/contoh', 'contoh')->name('contoh');
            Route::post('/baca', 'baca')->name('baca');
            Route::post('/periksa', 'periksa')->name('periksa');
            Route::post('/simpan', 'simpan')->name('simpan');
        });

    Route::post('/mesin/{mesin}/qr/regenerate', [
        MesinController::class,
        'regenerateQr',
    ])
        ->name('mesin.qr.regenerate')
        ->middleware('access:mesin.update');

    Route::get('/mesin/qr/print', [MesinController::class, 'printQrMassal'])
        ->name('mesin.qr.print-all')
        ->middleware('access:mesin.read');

    Route::get('/mesin/{mesin}/qr/print', [MesinController::class, 'printQr'])
        ->name('mesin.qr.print')
        ->middleware('access:mesin.read');

    Route::get('/mesin/{mesin}/edit', [MesinController::class, 'edit'])
        ->name('mesin.edit')
        ->middleware('access:mesin.update');

    Route::put('/mesin/{mesin}', [MesinController::class, 'update'])
        ->name('mesin.update')
        ->middleware('access:mesin.update');


    // Riwayat kerusakan mesin per periode.
    Route::get('/mesin/riwayat-kerusakan', [RiwayatKerusakanMesinController::class, 'index'])
        ->name('mesin.riwayat')
        ->middleware('access:mesin.read');

    Route::get('/mesin/{mesin}/riwayat', [RiwayatKerusakanMesinController::class, 'show'])
        ->whereNumber('mesin')
        ->name('mesin.riwayat.show')
        ->middleware('access:mesin.read');

    // Route Arsip Mesin.
    Route::get('/mesin/arsip', [MesinController::class, 'arsip'])
        ->name('mesin.arsip')
        ->middleware('access:mesin.read');

    // Route Pindahkan Mesin ke Arsip.
    Route::delete('/mesin/{mesin}', [MesinController::class, 'destroy'])
        ->name('mesin.destroy')
        ->middleware('access:mesin.delete');

    // Route Restore (Kembalikan dari Arsip).
    Route::put('/mesin/{mesin}/restore', [MesinController::class, 'restore'])
        ->name('mesin.restore')
        ->middleware('access:mesin.update');


    /*
    |--------------------------------------------------------------------------
    | Sistem & Keamanan — Audit Log
    |--------------------------------------------------------------------------
    */

    Route::prefix('system/audit-log')
        ->name('system.audit-log.')
        ->middleware('access:audit.read')
        ->group(function () {

            Route::get('/', [AuditLogController::class, 'index'])
                ->name('index');

            Route::get('/export/csv', [AuditLogController::class, 'export'])
                ->name('export')
                ->middleware('access:audit.export');

            Route::get('/{log}', [AuditLogController::class, 'show'])
                ->name('show')
                ->middleware('access:audit.detail');
        });

});


/*
|--------------------------------------------------------------------------
| Alamat yang Tidak Dikenal
|--------------------------------------------------------------------------
| Lewat grup web supaya sesi terbaca dan halaman 404 tampil di dalam
| aplikasi bagi user yang sudah login.
|--------------------------------------------------------------------------
*/

Route::fallback(fn () => abort(404));
