<?php

use App\Services\BaseLocalEcoSuma;

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('ecosuma:preparar {--demo}', function (): int {
    try {
        app(BaseLocalEcoSuma::class)->verificar();
    } catch (\Throwable) {
        $this->error('No se verificó MySQL local. Revisa las credenciales y la base dedicada ecosuma_laravel.');

        return 1;
    }

    $this->info('Conexión verificada: MySQL en 127.0.0.1:'.config('database.connections.mysql.port').' / ecosuma_laravel.');
    $estado = $this->call('migrate', ['--force' => true]);

    return $estado ?: ($this->option('demo') ? $this->call('db:seed', ['--class' => 'EcoSumaDemoSeeder']) : 0);
})->purpose('Preparar únicamente la base MySQL local de EcoSuma');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
