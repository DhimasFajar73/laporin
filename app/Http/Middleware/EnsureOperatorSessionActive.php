<?php

namespace App\Http\Middleware;

use App\Services\OperatorShiftService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOperatorSessionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        $service = app(OperatorShiftService::class);

        // Sesi yang melewati toleransi ditutup malas (lazy) agar akses
        // data mesin langsung tertutup walau scheduler belum berjalan.
        $sesi = $service->activeSession($user);

        if (!$sesi) {
            return redirect()
                ->route('operator.checkin.index')
                ->with(
                    'error',
                    'Akses input data mesin memerlukan check in shift yang masih aktif.'
                );
        }

        $request->attributes->set('operator_session', $sesi);

        return $next($request);
    }
}
