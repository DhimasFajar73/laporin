<?php

namespace App\Providers;

use App\Models\LaporanKerusakan;
use App\Models\Mesin;
use App\Models\User;
use App\Observers\LaporanObserver;
use App\Observers\MesinObserver;
use App\Observers\UserObserver;
use App\Observers\NotificationObserver;
use App\Support\Navigation;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Paksa HTTPS kalau diakses lewat ngrok / proxy HTTPS
        if (
            request()->header('x-forwarded-proto') === 'https'
            || str_contains(request()->getHost(), 'ngrok')
        ) {
            URL::forceScheme('https');
        }

        Paginator::useTailwind();

        Blade::if('access', function (string $permission) {
            $user = Auth::user();
            return $user && $user->hasPermission($permission);
        });

        /*
        |--------------------------------------------------------------------------
        | Scalability: Cegah N+1 Query (development)
        |--------------------------------------------------------------------------
        */
        Model::preventLazyLoading(!app()->isProduction());
        Model::preventSilentlyDiscardingAttributes(!app()->isProduction());

        /*
        |--------------------------------------------------------------------------
        | Rate Limiter
        |--------------------------------------------------------------------------
        */
        RateLimiter::for('login', function (Request $request) {
            $nik = strtoupper(trim((string) $request->input('nik', '')));
            return Limit::perMinute(5)->by($nik . '|' . $request->ip());
        });

        RateLimiter::for('password-confirm', function (Request $request) {
            return Limit::perMinute(3)->by(
                ($request->user()?->id_user ?? 'guest') . '|' . $request->ip()
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Scalability: Cache notifikasi (30 detik)
        |--------------------------------------------------------------------------
        */
        View::composer('layouts.app', function ($view) {
            if (!Auth::check()) {
                return;
            }

            $userId = Auth::id();

            $notifications = Cache::remember("notif.list.{$userId}", 30, fn () =>
                Auth::user()->notifications()->take(5)->get()
            );

            $unreadCount = Cache::remember("notif.unread.{$userId}", 30, fn () =>
                Auth::user()->unreadNotifications()->count()
            );

            $view->with([
                'notifications' => $notifications,
                'unreadCount'   => $unreadCount,
                'navigation'    => Navigation::for(Auth::user()),
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | Observer — invalidate cache dashboard otomatis
        |--------------------------------------------------------------------------
        */
        LaporanKerusakan::observe(LaporanObserver::class);
        User::observe(UserObserver::class);
        Mesin::observe(MesinObserver::class);

        /*
        |--------------------------------------------------------------------------
        | Observer — invalidate cache notifikasi otomatis
        |--------------------------------------------------------------------------
        */
        DatabaseNotification::observe(NotificationObserver::class);
    }
}