<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akses fitur Gambar Mata rawat jalan, hanya untuk akun dokter yang terdaftar di config('rme.gambar_mata.dokter').
 */
class DokterMata
{
    public static function boleh(): bool
    {
        return session('role') === 'user'
            && in_array((string) session('decrypted_id'), config('rme.gambar_mata.dokter', []), true);
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(self::boleh(), 403);

        return $next($request);
    }
}
