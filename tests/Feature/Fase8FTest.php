<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\Beneficio;
use App\Models\Campana;
use App\Models\Material;
use App\Models\Taller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class Fase8FTest extends TestCase
{
    use RefreshDatabase;

    public function test_directorio_tiene_busqueda_individual_y_paginacion_separadas(): void
    {
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR']);
        $persona = User::factory()->create(['name'=>'Lucía Rivera']);
        User::factory()->count(13)->create();
        $base = '/panel/administrador/usuarios';
        $this->actingAs($admin)->get($base.'?por_pagina=25')->assertOk()->assertSee('Mostrando 1 a 15');
        $this->get($base.'?persona=Rivera',['X-EcoSuma-Listado'=>'1'])->assertOk()->assertSee($persona->name)->assertSee('1 a 1 de 1');
        $this->get($base.'?persona='.substr($persona->codigo_ciudadano,-4))->assertOk()->assertSee($persona->name);
        $this->get('/panel/administrador/reportes-y-consultas')->assertOk()
            ->assertDontSee('name="nombre_ciudadano"',false)->assertDontSee('name="codigo"',false)->assertDontSee('name="correo_busqueda"',false);
    }

    public function test_los_trece_reportes_y_sus_opciones_generales_responden(): void
    {
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR']);
        $this->actingAs($admin);
        foreach (['usuarios','reciclados','centros','participacion','otorgados','movimientos','actividad','consultas','beneficios','canjes','reportes','talleres','campanas'] as $tipo) {
            $this->get('/panel/administrador/reportes-y-consultas?tipo='.$tipo.'&periodo=mes-anterior')->assertOk();
        }
        $this->get('/panel/administrador/reportes/pdf?periodo=ano')->assertOk()->assertHeader('Content-Type','application/pdf');
    }

    public function test_el_operador_busca_por_codigo_y_el_restablecimiento_respeta_otras_pestanas(): void
    {
        $sede = CentroAcopio::create(['nombre'=>'Centro de prueba 8F','direccion'=>'Calle de prueba']);
        $persona = User::factory()->create();
        $operador = User::factory()->create(['rol'=>'ACOPIO','centro_id'=>$sede->id,'preferencias'=>['tema'=>'oscuro','sonido'=>'si']]);
        $this->actingAs($operador)->getJson('/gestion/ciudadanos/buscar?nombre='.strtolower($persona->codigo_ciudadano))
            ->assertOk()->assertJsonPath('0.codigo_ciudadano',$persona->codigo_ciudadano);
        $this->get('/panel/acopio/consultas-generales?tipo=usuarios')->assertOk()->assertDontSee('name="codigo"',false);
        $this->post('/mi-perfil/apariencia',['restablecer'=>1])->assertRedirect();
        $this->assertSame(['sonido'=>'si'],$operador->fresh()->preferencias);
        $this->get('/gestion/programas/campanas')->assertForbidden();
    }

    public function test_administrador_puede_editar_campanas_beneficios_y_ecopuntos(): void
    {
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR']);
        $sedes = collect(['Centro norte','Centro sur'])->map(fn ($nombre) => CentroAcopio::create(['nombre'=>$nombre,'direccion'=>'Calle de prueba']));
        $materiales = collect(['Cartón 8F','Vidrio 8F'])->map(fn ($nombre) => Material::create(['nombre'=>$nombre,'categoria'=>'Prueba','puntos_por_kg'=>12]));
        $vigencia = ['nombre'=>'Campaña 8F','descripcion'=>'Registro de pruebas','desde'=>'2026-11-01','hasta'=>'2026-12-01'];
        $seleccion = ['estado'=>'Borrador','materiales'=>$materiales->pluck('id')->all(),'centros'=>$sedes->pluck('id')->all()];
        $this->actingAs($admin)->post('/gestion/programas/campanas',$vigencia+$seleccion)->assertRedirect('/panel/administrador/campanas');
        $campana = Campana::firstOrFail();
        $this->get('/gestion/programas/campanas/'.$campana->id)->assertOk()->assertSee('Materiales involucrados')->assertSee('Centros participantes');
        $this->assertSame(2,$campana->materiales()->count());
        $this->post('/gestion/programas/campanas/'.$campana->id,$vigencia+[
            'estado'=>'Borrador','materiales'=>[$materiales->first()->id],'centros'=>[$sedes->last()->id],
        ])->assertRedirect('/panel/administrador/campanas');
        $this->assertSame([$sedes->last()->id],$campana->fresh()->centros->modelKeys());
        $beneficio = ['puntos'=>30,'stock'=>5,'activo'=>true]+$vigencia;
        $this->post('/gestion/programas/beneficios',$beneficio)->assertRedirect('/panel/administrador/beneficios');
        $beneficioId = Beneficio::firstOrFail()->id;
        $this->post('/gestion/programas/beneficios/'.$beneficioId,['stock'=>3]+$beneficio)->assertRedirect('/panel/administrador/beneficios');
        $this->assertSame(3,Beneficio::findOrFail($beneficioId)->stock);
        $rutaTasa = '/gestion/materiales/'.$materiales->first()->id.'/tasa';
        $this->get($rutaTasa)->assertOk()->assertSee('Editar EcoPuntos');
        $this->post($rutaTasa,['tasa'=>16])->assertRedirect('/panel/administrador/materiales');
        $this->assertSame(16,$materiales->first()->fresh()->tasa());
    }

    public function test_fecha_final_incluye_el_ultimo_segundo_del_dia_local(): void
    {
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR']);
        User::factory()->create(['name'=>'Cierre del día','created_at'=>'2026-11-28 05:59:59']);
        User::factory()->create(['name'=>'Registro del día siguiente','created_at'=>'2026-11-28 06:00:00']);
        $this->actingAs($admin)->get('/panel/administrador/reportes-y-consultas?tipo=usuarios&desde=2026-11-27&hasta=2026-11-27')
            ->assertOk()->assertSee('1 resultados encontrados')->assertDontSee('Cierre del día')->assertDontSee('Registro del día siguiente');
    }

    public function test_taller_permita_retirar_la_imagen_sin_borrar_el_archivo(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR']);
        $datos = ['nombre'=>'Taller 8F','descripcion'=>'Actividad ambiental','fecha'=>'2026-11-27',
            'horario'=>'09:00','ubicacion'=>'Aula','cupo'=>20,'estado'=>'Borrador'];
        $imagen = new UploadedFile(public_path('imagenes/logo-ecosuma-web.png'),'prueba.png','image/png',null,true);
        $this->actingAs($admin)->post('/gestion/programas/talleres',$datos+['imagen'=>$imagen])->assertRedirect('/panel/administrador/talleres');
        $taller = Taller::query()->sole();
        $ruta = $taller->imagen;
        $this->assertNotNull($ruta);
        Storage::disk('local')->assertExists($ruta);
        $this->get('/gestion/programas/talleres/'.$taller->id)->assertOk()->assertSee('Retirar imagen guardada');
        $this->post('/gestion/programas/talleres/'.$taller->id,$datos+['retirar_imagen'=>1])->assertRedirect('/panel/administrador/talleres');
        $this->assertNull($taller->fresh()->imagen);
        Storage::disk('local')->assertExists($ruta);
    }
}
