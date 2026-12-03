<?php

use App\Http\Controllers\Api\VerifikasiBerkasController;
use App\Http\Middleware\IzinVerifikasiBerkas;
use Illuminate\Support\Facades\Route;

// Dipanggil server TTE (tte.rsunirwana.id) saat QR di PDF dipindai. Tanpa sesi dan tanpa CSRF.
Route::get('/verifikasi/{kode}', VerifikasiBerkasController::class)
    ->middleware([IzinVerifikasiBerkas::class, 'throttle:120,1'])
    ->name('api.verifikasi');
