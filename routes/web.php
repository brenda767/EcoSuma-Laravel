<?php

use App\Http\Controllers\CatalogoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('materiales.index');
});

Route::get('/materiales', [CatalogoController::class, 'materiales'])->name('materiales.index');
Route::get('/materiales/{id}', [CatalogoController::class, 'material'])->whereNumber('id')->name('materiales.show');
Route::get('/centros-acopio', [CatalogoController::class, 'centros'])->name('centros.index');
Route::get('/centros-acopio/cercanos', [CatalogoController::class, 'cercanos'])->name('centros.cercanos');
Route::get('/centros-acopio/{id}', [CatalogoController::class, 'centro'])->whereNumber('id')->name('centros.show');
