<?php

use App\Services\BaseLocalEcoSuma;
use App\Events\OperacionEcoSuma;
use App\Models\Campana;
use App\Models\CentroAcopio;
use App\Models\Taller;

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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

Artisan::command('ecosuma:recordatorios', function (): void {
    $hoy = today()->toDateString();
    CentroAcopio::query()->where('activo', true)->whereHas('reciclajes', fn ($q) => $q->where('estado', 'Pendiente'))->each(function ($centro) use ($hoy): void {
        OperacionEcoSuma::dispatch('pendientes:'.$centro->id.':'.$hoy, 'entrega.recordatorio',
            'Tu centro tiene entregas pendientes.', '/panel/acopio/reciclajes?estado=Pendiente', 'ACOPIO', $centro->id);
    });
    Campana::query()->vigente()->whereDate('hasta', '<=', today()->addDays(3))->each(function ($campana): void {
        OperacionEcoSuma::dispatch('campana:fin:'.$campana->id.':'.$campana->hasta, 'campana.recordatorio',
            'Una campaña está por finalizar.', '/panel/administrador/campanas', 'ADMINISTRADOR');
    });
    Taller::query()->publico()->whereBetween('fecha', [$hoy, today()->addDays(3)->toDateString()])->each(function ($taller): void {
        OperacionEcoSuma::dispatch('taller:inicio:'.$taller->id.':'.$taller->fecha, 'taller.recordatorio',
            'Se acerca la fecha de un taller.', '/panel/administrador/talleres', 'ADMINISTRADOR');
    });
})->purpose('Registrar recordatorios internos de EcoSuma');

Schedule::command('ecosuma:recordatorios')->dailyAt('09:00')->timezone('America/Mexico_City')->withoutOverlapping();
