<?php

use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\AdministracionKtorController;
use App\Http\Controllers\CiudadanosController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\FormularioKtorController;
use App\Http\Controllers\GestionEcoSumaController;
use App\Http\Controllers\ProgramaEcoSumaController;
use App\Http\Controllers\RecuperacionController;
use App\Http\Controllers\RecuperacionKtorController;
use App\Http\Controllers\NotificacionesController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\OperacionKtorController;
use App\Http\Controllers\PerfilEcoSumaController;
use App\Http\Controllers\ConfiguracionEcoSumaController;
use App\Http\Controllers\SesionController;
use App\Http\Middleware\RequiereRolEcoSuma;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogoController::class, 'inicio'])->name('inicio');
Route::get('/actividades/{tipo}', [CatalogoController::class, 'programas'])->whereIn('tipo', ['talleres', 'campanas'])->name('actividades');

Route::get('/materiales', [CatalogoController::class, 'materiales'])->name('materiales.index');
Route::get('/materiales/{material}/imagen', [CatalogoController::class, 'imagenMaterial'])->whereNumber('material')->name('materiales.imagen');
Route::get('/materiales/{id}', [CatalogoController::class, 'material'])->whereNumber('id')->name('materiales.show');
Route::get('/centros-acopio', [CatalogoController::class, 'centros'])->name('centros.index');
Route::get('/centros-acopio/cercanos', [CatalogoController::class, 'cercanos'])->name('centros.cercanos');
Route::get('/centros-acopio/{id}', [CatalogoController::class, 'centro'])->whereNumber('id')->name('centros.show');

Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirigir'])->middleware('throttle:12,1,google-inicio')->name('google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1,google-respuesta')->name('google.callback');
Route::get('/iniciar-sesion', [SesionController::class, 'mostrar'])->name('login');
Route::post('/iniciar-sesion', [SesionController::class, 'iniciar'])->middleware('throttle:8,1')->name('login.iniciar');
Route::post('/cerrar-sesion', [SesionController::class, 'cerrar'])->name('logout');
Route::prefix('operacion')->name('ktor.')->group(function (): void {
    Route::get('/configuracion/{pestana?}', [ConfiguracionEcoSumaController::class, 'editar'])
        ->whereIn('pestana', ['cuenta', 'apariencia', 'accesibilidad', 'notificaciones', 'seguridad'])->name('configuracion.editar');
    Route::post('/configuracion/{pestana}', [ConfiguracionEcoSumaController::class, 'guardarKtor'])
        ->whereIn('pestana', ['apariencia', 'accesibilidad', 'notificaciones'])->name('configuracion.guardar');
    Route::get('/personalizacion/eco-personaje', [PerfilEcoSumaController::class, 'editar'])->name('personaje.editar');
    Route::post('/personalizacion/eco-personaje', [PerfilEcoSumaController::class, 'guardar'])->name('personaje.guardar');
    Route::get('/reciclaje/pdf', [OperacionKtorController::class, 'reporte'])->name('reciclaje.pdf');
    Route::get('/formularios/{tipo}', [FormularioKtorController::class, 'editar'])->name('formularios.nuevo');
    Route::get('/formularios/{tipo}/{id}', [FormularioKtorController::class, 'editar'])->whereNumber('id')->name('formularios.editar');
    Route::post('/personal', [AdministracionKtorController::class, 'crearPersonal'])->name('personal.crear');
    Route::put('/personal/{id}/centro', [AdministracionKtorController::class, 'asignarCentro'])->whereNumber('id')->name('personal.centro');
    Route::put('/beneficios/{id}', [AdministracionKtorController::class, 'editarBeneficio'])->whereNumber('id')->name('beneficios.editar');
    Route::put('/beneficios/{id}/{accion}', [AdministracionKtorController::class, 'estadoBeneficio'])
        ->whereNumber('id')->whereIn('accion', ['stock', 'desactivar', 'reactivar'])->name('beneficios.estado');
    Route::put('/programas/campanas/{id}/centros/{accion}', [AdministracionKtorController::class, 'centroCampana'])
        ->whereNumber('id')->whereIn('accion', ['asignar', 'desactivar'])->name('programas.centros');
    Route::put('/programas/{tipo}/{id}', [AdministracionKtorController::class, 'editarPrograma'])
        ->whereNumber('id')->whereIn('tipo', ['talleres', 'campanas'])->name('programas.editar');
    Route::get('/buscar/ciudadanos', [OperacionKtorController::class, 'buscarCiudadanos'])
        ->middleware('throttle:45,1,buscar-ciudadanos-ktor')->name('ciudadanos.buscar');
    Route::get('/{seccion?}', [OperacionKtorController::class, 'panel'])->name('panel');
    Route::post('/entregas', [OperacionKtorController::class, 'registrarEntrega'])->name('entregas.registrar');
    Route::put('/entregas/{id}/{accion}', [OperacionKtorController::class, 'resolverEntrega'])
        ->whereNumber('id')->whereIn('accion', ['confirmar', 'rechazar'])->name('entregas.resolver');
    Route::post('/ciudadanos', [OperacionKtorController::class, 'registrarCiudadano'])->name('ciudadanos.registrar');
    Route::post('/centros', [OperacionKtorController::class, 'crearCentro'])->name('centros.crear');
    Route::put('/mi-centro', [OperacionKtorController::class, 'editarMiCentro'])->name('centro.editar');
    Route::post('/materiales/catalogo', [AdministracionKtorController::class, 'crearMaterial'])->name('materiales.crear');
    Route::post('/materiales', [OperacionKtorController::class, 'agregarMaterial'])->name('materiales.agregar');
    Route::put('/materiales/{id}', [OperacionKtorController::class, 'cambiarMaterial'])->whereNumber('id')->name('materiales.cambiar');
    Route::post('/beneficios', [AdministracionKtorController::class, 'crearBeneficio'])->name('beneficios.crear');
    Route::put('/canjes/{id}/{accion}', [AdministracionKtorController::class, 'resolverCanje'])
        ->whereNumber('id')->whereIn('accion', ['confirmar', 'cancelar'])->name('canjes.resolver');
    Route::post('/programas/{tipo}', [AdministracionKtorController::class, 'crearPrograma'])
        ->whereIn('tipo', ['talleres', 'campanas'])->name('programas.crear');
    Route::put('/programas/{tipo}/{id}/{accion}', [AdministracionKtorController::class, 'actualizarPrograma'])
        ->whereNumber('id')->whereIn('tipo', ['talleres', 'campanas'])->whereIn('accion', ['publicar', 'cancelar'])
        ->name('programas.actualizar');
});

Route::get('/recuperar-contrasena', [RecuperacionController::class, 'solicitar'])->name('password.request');
Route::post('/recuperar-contrasena', [RecuperacionController::class, 'enviar'])->middleware('throttle:5,1,solicitar-recuperacion')->name('password.email');
Route::post('/recuperar-contrasena/verificar', [RecuperacionKtorController::class, 'verificar'])
    ->middleware('throttle:10,15,verificar-recuperacion-ktor')->name('password.ktor.verify');
Route::post('/recuperar-contrasena/restablecer', [RecuperacionKtorController::class, 'restablecer'])
    ->middleware('throttle:5,15,restablecer-recuperacion-ktor')->name('password.ktor.update');
Route::get('/restablecer-contrasena/{token}', [RecuperacionController::class, 'formulario'])->name('password.reset');
Route::post('/restablecer-contrasena', [RecuperacionController::class, 'actualizar'])->middleware('throttle:5,1,restablecer-clave')->name('password.update');
Route::middleware('auth')->group(function (): void {
    Route::get('/mi-ecopersonaje', [PerfilEcoSumaController::class, 'editar'])->name('perfil.editar');
    Route::post('/mi-ecopersonaje', [PerfilEcoSumaController::class, 'guardar'])->name('perfil.guardar');
});
Route::middleware(RequiereRolEcoSuma::class.':ADMINISTRADOR,ACOPIO')->group(function (): void {
    Route::post('/auth/google/vincular', [GoogleAuthController::class, 'vincular'])->middleware('throttle:6,1,google-confirmar-clave')->name('google.vincular');
    Route::delete('/auth/google/vinculo', [GoogleAuthController::class, 'desvincular'])->middleware('throttle:6,1,google-confirmar-clave')->name('google.desvincular');
    Route::get('/mi-perfil/{pestana?}', [ConfiguracionEcoSumaController::class, 'editar'])->whereIn('pestana', ['cuenta','apariencia','accesibilidad','notificaciones','seguridad'])->name('configuracion.editar');
    Route::post('/mi-perfil/{pestana}', [ConfiguracionEcoSumaController::class, 'guardar'])->whereIn('pestana', ['cuenta','apariencia','accesibilidad','notificaciones','seguridad'])->middleware('throttle:15,1')->name('configuracion.guardar');
    Route::get('/notificaciones', [NotificacionesController::class, 'index'])->name('notificaciones');
    Route::get('/ciudadanos', [CiudadanosController::class, 'index'])->name('ciudadanos.index');
    Route::get('/ciudadanos/{ciudadano}', [CiudadanosController::class, 'detalle'])->whereUuid('ciudadano')->name('ciudadanos.detalle');
    Route::get('/notificaciones/recientes', [NotificacionesController::class, 'recientes'])->name('notificaciones.recientes');
    Route::get('/notificaciones/{id}', [NotificacionesController::class, 'detalle'])->whereUuid('id')->name('notificaciones.detalle');
    Route::get('/panel/canjes/detalle/{canje}', [PanelController::class, 'detalleCanje'])->whereNumber('canje')->name('panel.canje.detalle');
    Route::post('/notificaciones/leer/{id}', [NotificacionesController::class, 'leer'])->whereUuid('id')->name('notificaciones.leer');
});
Route::get('/programas/{tipo}/{id}/imagen', [ProgramaEcoSumaController::class, 'imagen'])->whereNumber('id')->name('programas.imagen');
Route::middleware(RequiereRolEcoSuma::class.':ADMINISTRADOR')->prefix('gestion/programas')->name('programas.')->group(function (): void {
    Route::get('{tipo}/{id?}', [ProgramaEcoSumaController::class, 'editar'])->whereNumber('id')->name('editar');
    Route::post('{tipo}/{id?}', [ProgramaEcoSumaController::class, 'guardar'])->whereNumber('id')->name('guardar');
});

Route::prefix('panel')->name('panel.')->group(function (): void {
    Route::middleware(RequiereRolEcoSuma::class.':ACOPIO')->group(function (): void {
        Route::get('/acopio/{seccion?}', [PanelController::class, 'mostrar'])->name('acopio');
        Route::get('/acopio/consultas-generales/pdf', [PanelController::class, 'exportarAcopio'])->name('acopio.pdf');
        Route::post('/acopio/reciclajes', [PanelController::class, 'registrarEntrega'])->name('entrega');
        Route::patch('/acopio/reciclajes/{id}', [PanelController::class, 'resolverEntrega'])->whereNumber('id')->name('resolver');
        Route::put('/acopio/materiales', [PanelController::class, 'actualizarMateriales'])->name('aceptacion');
    });
    Route::middleware(RequiereRolEcoSuma::class.':ADMINISTRADOR')->group(function (): void {
        Route::get('/administrador/{seccion?}', [PanelController::class, 'mostrar'])->name('administrador');
        Route::post('/administrador/usuarios', [PanelController::class, 'crearPersonal'])->name('personal');
        Route::post('/administrador/canjes', [PanelController::class, 'canjear'])->name('canjear');
        Route::get('/administrador/{seccion}/pdf', [PanelController::class, 'exportar'])->name('pdf');
    });
});

Route::prefix('gestion')->name('gestion.')->group(function (): void {
    Route::middleware(RequiereRolEcoSuma::class.':ADMINISTRADOR')->group(function (): void {
        Route::get('centros/personal/nuevo', [PanelController::class, 'nuevoPersonal'])->name('centros.personal.nuevo');
        Route::post('centros/personal', [PanelController::class, 'crearPersonal'])->name('centros.personal.crear');
        Route::post('centros/{centro}/encargados/{cuenta}/reenviar', [GestionEcoSumaController::class, 'reenviarInvitacion'])->whereUuid('cuenta')
            ->middleware('throttle:6,1,invitaciones-acopio')->name('centros.encargados.reenviar');
        Route::get('centros/nuevo', [GestionEcoSumaController::class, 'nuevoCentro'])->name('centros.nuevo');
        Route::post('centros', [GestionEcoSumaController::class, 'crearCentro'])->name('centros.crear');
        Route::get('centros/{centro}/responsable', [GestionEcoSumaController::class, 'responsable'])->name('centros.responsable');
        Route::post('centros/{centro}/responsable', [GestionEcoSumaController::class, 'guardarResponsable'])->name('centros.responsable.guardar');
        Route::get('materiales/{material}/tasa', [GestionEcoSumaController::class, 'tasa'])->name('materiales.tasa');
        Route::post('materiales/{material}/tasa', [GestionEcoSumaController::class, 'guardarTasa'])->name('materiales.tasa.guardar');
        Route::get('canjes/ciudadanos', [GestionEcoSumaController::class, 'buscarCiudadanosCanje'])
            ->middleware('throttle:60,1,ciudadanos-canje')->name('canjes.ciudadanos');
        Route::get('canjes/saldo', [GestionEcoSumaController::class, 'saldo'])->name('canjes.saldo');
    });
    Route::middleware(RequiereRolEcoSuma::class.':ACOPIO')->group(function (): void {
        Route::get('materiales/nuevo', [GestionEcoSumaController::class, 'nuevoMaterial'])->name('materiales.nuevo');
        Route::post('materiales', [GestionEcoSumaController::class, 'crearMaterial'])->name('materiales.crear');
        Route::get('mi-centro', [GestionEcoSumaController::class, 'miCentro'])->name('mi-centro');
        Route::post('mi-centro', [GestionEcoSumaController::class, 'guardarMiCentro'])->name('mi-centro.guardar');
        Route::get('ciudadanos/nuevo', [GestionEcoSumaController::class, 'nuevoCiudadano'])->name('ciudadanos.nuevo');
        Route::get('ciudadanos/buscar', [GestionEcoSumaController::class, 'buscarCiudadanos'])->middleware('throttle:90,1')->name('ciudadanos.buscar');
        Route::post('ciudadanos', [GestionEcoSumaController::class, 'crearCiudadano'])->name('ciudadanos.crear');
    });
});
