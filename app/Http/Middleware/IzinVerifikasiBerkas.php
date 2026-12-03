<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API verifikasi hanya untuk server TTE: IP terdaftar dan kunci bersama. Kunci kosong di .env menolak semua,
 * supaya lupa mengisi kunci tidak membuka API. Ditolak tanpa isi, tanpa petunjuk apa yang salah.
 */
class IzinVerifikasiBerkas
{
    public function handle(Request $request, Closure $next): Response
    {
        $kunci = (string) config('rme.qr.verifikasi_kunci');
        $ipBoleh = in_array($request->ip(), (array) config('rme.qr.verifikasi_ip'), true);
        $kunciCocok = $kunci !== '' && hash_equals($kunci, (string) $request->header('X-Kunci-Verifikasi'));

        if (!$ipBoleh || !$kunciCocok) {
            return response('', 403);
        }

        return $next($request);
    }
}
