<?php

namespace App\Providers;

use App\Http\Controllers\DemostracionController;
use App\Paneles\DatosPanel;
use App\Paneles\Demo\DatosDemostracion;
use App\Services\CatalogoLocal;
use App\Services\CatalogoPublico;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->when(DemostracionController::class)->needs(DatosPanel::class)->give(DatosDemostracion::class);
        $this->app->bind(CatalogoPublico::class, CatalogoLocal::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
