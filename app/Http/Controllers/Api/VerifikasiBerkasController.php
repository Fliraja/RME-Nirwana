<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Berkas\BerkasQr;
use Illuminate\Http\JsonResponse;

class VerifikasiBerkasController extends Controller
{
    public function __invoke(string $kode, BerkasQr $berkas): JsonResponse
    {
        $hasil = $berkas->periksa($kode);

        return $hasil === null
            ? response()->json(['status' => 'tidak_terdaftar'], 404)
            : response()->json($hasil);
    }
}
