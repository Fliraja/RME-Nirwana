<?php

namespace App\Providers;

use App\Services\Berkas\DaftarSumberBerkas;
use App\Services\Berkas\SumberResumeRalan;
use App\Services\Berkas\SumberResumeRanap;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DaftarSumberBerkas::class, fn ($app) => new DaftarSumberBerkas([
            $app->make(SumberResumeRalan::class),
            $app->make(SumberResumeRanap::class),
        ]));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Carbon::setLocale('id');
    }
}
