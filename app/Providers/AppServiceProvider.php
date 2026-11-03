<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use App\Models\User; // ← Import model User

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

        // Blade directive untuk cek permission
        Blade::if('access', function (string $permission) {
            /** @var User|null $user */
            $user = Auth::user();
            return $user && $user->hasPermission($permission);
        });

        /*
        |--------------------------------------------------------------------------
        | Share Notifikasi ke Layout
        |--------------------------------------------------------------------------
        */

        View::composer('layouts.app', function ($view) {
            if (Auth::check()) {
                /** @var User $user */
                $user = Auth::user();

                $notifications = $user->notifications()->take(5)->get();
                $unreadCount = $user->unreadNotifications()->count();

                $view->with([
                    'notifications' => $notifications,
                    'unreadCount'   => $unreadCount,
                ]);
            }
        });
    }
}