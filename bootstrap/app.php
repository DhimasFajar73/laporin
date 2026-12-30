<?php

use App\Http\Middleware\AccessMiddleware;
use App\Http\Middleware\EnsureOperatorSessionActive;
use App\Http\Middleware\ParameterAlamat;
use App\Http\Middleware\RequirePassword;
use App\Http\Middleware\RuangDemo;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        channels: __DIR__.'/../routes/channels.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up'
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Proxy HTTPS di komputer yang sama (misalnya `php artisan https:lokal`), supaya tautan memakai https.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        $middleware->append(SecurityHeaders::class);

        // Ruang demo harus terpasang sebelum user dan model dibaca.
        $middleware->web(append: [ParameterAlamat::class, RuangDemo::class]);
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: RuangDemo::class);

        // Sesi di perangkat lain berakhir begitu password akunnya diganti atau direset.
        $middleware->authenticateSessions();
        AuthenticateSession::redirectUsing(function (Request $request): string {
            $request->session()->flash('warning', 'Password akun ini sudah diganti. Masuk lagi dengan password baru.');

            return route('login');
        });

        // Webhook Telegram tidak memakai CSRF token; autentikasinya melalui
        // header X-Telegram-Bot-Api-Secret-Token yang divalidasi controller.
        $middleware->validateCsrfTokens(except: [
            'telegram/webhook',
        ]);

        $middleware->alias([
            'access'           => AccessMiddleware::class,
            'password.confirm' => RequirePassword::class,
            'operator.session' => EnsureOperatorSessionActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kode, nama, atau email yang sama disimpan orang lain di antara pemeriksaan form dan penyimpanan.
        $exceptions->render(function (UniqueConstraintViolationException $e, Request $request) {
            if ($request->isMethod('GET')) {
                return null;
            }

            $pesan = 'Belum tersimpan. Data yang sama baru saja disimpan. Muat ulang halaman, lalu periksa lagi.';

            return $request->expectsJson()
                ? response()->json(['message' => $pesan], 409)
                : back()->withInput($request->except(RequirePassword::RAHASIA))->withErrors(['bentrok' => $pesan]);
        });
    })
    ->create();