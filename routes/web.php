<?php

use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\SesionController;
use App\Http\Middleware\RequiereRolEcoSuma;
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
Route::post('/iniciar-sesion', [SesionController::class, 'iniciar'])->name('login.iniciar');
Route::post('/cerrar-sesion', [SesionController::class, 'cerrar'])->name('logout');

Route::prefix('panel')->name('panel.')->group(function (): void {
    Route::get('/ciudadano', [PanelController::class, 'ciudadano'])
        ->middleware(RequiereRolEcoSuma::class.':CIUDADANO')->name('ciudadano');
    Route::get('/acopio', [PanelController::class, 'acopio'])
        ->middleware(RequiereRolEcoSuma::class.':ACOPIO')->name('acopio');
    Route::get('/administrador', [PanelController::class, 'administrador'])
        ->middleware(RequiereRolEcoSuma::class.':ADMINISTRADOR')->name('administrador');
});
