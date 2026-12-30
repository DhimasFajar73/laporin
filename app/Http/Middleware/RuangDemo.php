<?php

namespace App\Http\Middleware;

use App\Support\DataSitus;
use App\Support\Demo\Ruang;
use App\Support\Demo\Skenario;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pengunjung demo bekerja di ruangnya sendiri. Session demo tidak pernah menyentuh data asli, dan sebaliknya. */
class RuangDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        $demo = $request->session()->get('demo');
        if (!$demo) return $next($request);

        // Tanpa ruangnya, id user di session ini bisa menunjuk ke user asli. Jadi session-nya harus dibuang.
        if (!Ruang::nyala() || !Ruang::ada($demo['ruang'])) {
            $request->session()->invalidate();
            if ($request->expectsJson()) abort(401);

            return redirect('/#demo')->with('kabar', 'Sesi demo sudah berakhir. Silakan mulai lagi.');
        }

        Ruang::pakai($demo['ruang']);
        // Catatan di database yang dipakai: session di cookie bisa tertimpa bila dua permintaan berjalan bersamaan.
        $demo['langkah'] = (int) DataSitus::tabel('uji')->where('id', $demo['uji'])->value('langkah');
        $request->session()->put('demo', $demo);
        // Password akun demo tidak diketahui siapa pun, jadi popup konfirmasinya dilewati.
        $request->session()->put('auth.password_confirmed_at', now()->getTimestamp());

        if ($request->files->count() && Ruang::penuh($demo['ruang'])) {
            $pesan = 'Ruang demo ini sudah penuh berkas. Keluar dari demo, lalu mulai lagi.';

            return $request->expectsJson() ? response()->json(['message' => $pesan], 422) : back()->with('error', $pesan);
        }

        $rute = $request->route()?->getName();
        $buka = $request->isMethod('GET');
        // Halaman dicatat sebelum digambar supaya pemandunya langsung maju; kalau ternyata gagal, dikembalikan.
        $maju = $buka && $this->cocok($demo, $rute);
        if ($maju) $request->session()->put('demo.langkah', $demo['langkah'] + 1);

        $response = $next($request);
        if ($rute === 'logout') return redirect('/#demo');

        $sesi = $request->session();
        $gagal = $response->getStatusCode() >= 400 || (!$buka && ($sesi->has('errors') || $sesi->has('error')));
        if ($maju && $gagal) $sesi->put('demo.langkah', $demo['langkah']);
        if (!$gagal && ($maju || (!$buka && $sesi->has('demo') && $this->cocok($demo, $rute)))) {
            $langkah = $demo['langkah'] + 1;
            $sesi->put('demo.langkah', $langkah);
            DataSitus::tabel('uji')->where('id', $demo['uji'])->update([
                'langkah' => $langkah,
                'selesai_pada' => $langkah === count(Skenario::PERAN[$demo['peran']]['langkah']) ? now() : null,
            ]);
        }

        return $response;
    }

    /** Hanya langkah yang sedang ditunggu, supaya membuka laporan lama tidak dihitung. */
    private function cocok(array $demo, ?string $rute): bool
    {
        return $rute !== null && in_array($rute, Skenario::PERAN[$demo['peran']]['langkah'][$demo['langkah']][0] ?? [], true);
    }
}
