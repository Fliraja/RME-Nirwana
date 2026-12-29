<?php

use App\Http\Middleware\DokterMata;
use App\Http\Middleware\HanyaDokterIgd;
use App\Http\Middleware\KunciRanapRalan;
use App\Http\Middleware\MultiRoleAuth;
use App\Http\Middleware\SatukanBarisBaru;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'multi.auth' => MultiRoleAuth::class,
            'dokter.igd' => HanyaDokterIgd::class,
            'dokter.mata' => DokterMata::class,
            'kunci.ranap' => KunciRanapRalan::class,
        ]);
        $middleware->web(append: [SatukanBarisBaru::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
