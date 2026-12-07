<?php

namespace App\Providers;

use App\Services\CatalogoLocal;
use App\Services\CatalogoPublico;
use App\Services\Ktor\Catalogo;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CatalogoPublico::class, fn ($app) => $app->make(
            ($app->isProduction() || config('services.ktor.operacion')) ? Catalogo::class : CatalogoLocal::class,
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(fn ($usuario, string $token) => rtrim(config('app.url'), '/')
            .route('password.reset', ['token' => $token, 'email' => $usuario->getEmailForPasswordReset()], false));
    }
}
