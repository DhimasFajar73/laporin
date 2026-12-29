<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Filter di alamat halaman selalu berupa teks. Alamat yang diubah menjadi larik
 * (misalnya ?status[]=x) diabaikan, supaya halamannya tetap terbuka dan tidak menjadi error 500.
 */
class ParameterAlamat
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            $request->query->replace(array_filter($request->query->all(), fn ($nilai) => !is_array($nilai)));
        }

        return $next($request);
    }
}
