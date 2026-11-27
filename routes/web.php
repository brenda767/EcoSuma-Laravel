<?php

use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\DemostracionController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\SesionController;
use App\Http\Middleware\RequiereRolEcoSuma;
use App\Http\Middleware\SoloDemoLocal;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('materiales.index');
});

Route::get('/materiales', [CatalogoController::class, 'materiales'])->name('materiales.index');
Route::get('/materiales/{id}', [CatalogoController::class, 'material'])->whereNumber('id')->name('materiales.show');
Route::get('/centros-acopio', [CatalogoController::class, 'centros'])->name('centros.index');
Route::get('/centros-acopio/cercanos', [CatalogoController::class, 'cercanos'])->name('centros.cercanos');
Route::get('/centros-acopio/{id}', [CatalogoController::class, 'centro'])->whereNumber('id')->name('centros.show');

Route::get('/iniciar-sesion', [SesionController::class, 'mostrar'])->name('login');
Route::post('/iniciar-sesion', [SesionController::class, 'iniciar'])->middleware('throttle:8,1')->name('login.iniciar');
Route::get('/registro', [SesionController::class, 'mostrarRegistro'])->name('registro');
Route::post('/registro', [SesionController::class, 'registrar'])->middleware('throttle:5,1')->name('registro.crear');
Route::post('/cerrar-sesion', [SesionController::class, 'cerrar'])->name('logout');

Route::prefix('demo')->name('demo.')->middleware(SoloDemoLocal::class)->group(function (): void {
    Route::get('/', [DemostracionController::class, 'inicio'])->name('inicio');
    Route::post('/perfil/{perfil}', [DemostracionController::class, 'elegir'])->name('perfil')->block();
    Route::post('/salir', [DemostracionController::class, 'salir'])->name('salir')->block();
    Route::get('/panel/{seccion?}', [DemostracionController::class, 'panel'])->name('panel');
    Route::post('/reciclajes', [DemostracionController::class, 'registrar'])->name('reciclajes.registrar')->block();
    Route::patch('/reciclajes/{id}', [DemostracionController::class, 'resolver'])->whereNumber('id')->name('reciclajes.resolver')->block();
    Route::post('/usuarios', [DemostracionController::class, 'crearPersonal'])->name('usuarios.crear')->block();
});

Route::prefix('panel')->name('panel.')->group(function (): void {
    Route::middleware(RequiereRolEcoSuma::class.':CIUDADANO')->group(function (): void {
        Route::get('/ciudadano/{seccion?}', [PanelController::class, 'mostrar'])->name('ciudadano');
        Route::post('/ciudadano/canjes', [PanelController::class, 'canjear'])->name('canjear');
    });
    Route::middleware(RequiereRolEcoSuma::class.':ACOPIO')->group(function (): void {
        Route::get('/acopio/{seccion?}', [PanelController::class, 'mostrar'])->name('acopio');
        Route::post('/acopio/reciclajes', [PanelController::class, 'registrarEntrega'])->name('entrega');
        Route::patch('/acopio/reciclajes/{id}', [PanelController::class, 'resolverEntrega'])->whereNumber('id')->name('resolver');
    });
    Route::middleware(RequiereRolEcoSuma::class.':ADMINISTRADOR')->group(function (): void {
        Route::get('/administrador/{seccion?}', [PanelController::class, 'mostrar'])->name('administrador');
        Route::post('/administrador/usuarios', [PanelController::class, 'crearPersonal'])->name('personal');
    });
});
