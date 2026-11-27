<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePassword
{
    protected int $timeout = 900;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $confirmedAt = session('auth.password_confirmed_at');

        if (!$confirmedAt || (time() - $confirmedAt) > $this->timeout) {
            session(['auth.password_confirmed_url' => $request->fullUrl()]);

            return redirect()
                ->route('password.confirm')
                ->with('warning', 'Konfirmasi password diperlukan untuk tindakan ini.');
        }

        return $next($request);
    }
}