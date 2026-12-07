<?php

namespace Tests\Feature;

use App\Models\Beneficio;
use App\Models\Canje;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class Fase10GTest extends TestCase
{
    use RefreshDatabase;

    public function test_directorio_ordena_por_codigo_nombre_y_fecha_sin_alterar_identificadores(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $zeta = User::factory()->create(['name' => 'Zeta Código Uno', 'created_at' => now()->subDay()]);
        $alfa = User::factory()->create(['name' => 'Alfa Código Dos']);
        [$eco, $uuid] = [$zeta->codigo_ciudadano, $zeta->public_id];
        $this->actingAs($admin)->get('/ciudadanos')->assertOk()->assertSeeInOrder([$zeta->name, $alfa->name]);
        $this->get('/ciudadanos?orden=nombre')->assertOk()->assertSeeInOrder([$alfa->name, $zeta->name]);
        $this->get('/ciudadanos?orden=fecha')->assertOk()->assertSeeInOrder([$alfa->name, $zeta->name]);
        $this->assertSame($eco, $zeta->fresh()->codigo_ciudadano);
        $this->assertSame($uuid, $zeta->fresh()->public_id);
    }

    public function test_canjes_se_ordena_y_solo_reportes_muestra_filtros_y_pdf(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $persona = User::factory()->create();
        $beneficio = Beneficio::create(['nombre' => 'Kit de prueba', 'descripcion' => 'Beneficio de prueba', 'puntos' => 5, 'stock' => 4]);
        $datos = ['usuario_id'=>$persona->id, 'operador_id'=>$admin->id, 'beneficio_id'=>$beneficio->id, 'puntos'=>5];
        $primero = Canje::create($datos + ['solicitud'=>Str::uuid(), 'created_at'=>now()]);
        $segundo = Canje::create($datos + ['solicitud'=>Str::uuid(), 'created_at'=>now()->subDay()]);
        $base = '/panel/administrador/canjes';
        $this->actingAs($admin)->get($base)->assertOk()->assertDontSee('name="folio"', false)
            ->assertDontSee('Descargar reporte PDF')->assertSee('data-canje-confirmar', false)
            ->assertSeeInOrder([$segundo->folio_publico, $primero->folio_publico]);
        $this->get($base.'?orden=folio_asc')->assertOk()->assertSeeInOrder([$primero->folio_publico, $segundo->folio_publico]);
        $this->get($base.'?orden=fecha_desc')->assertOk()->assertSeeInOrder([$primero->folio_publico, $segundo->folio_publico]);
        $args = '?tipo=canjes&folio='.$segundo->folio_publico;
        $this->get('/panel/administrador/reportes-y-consultas'.$args)
            ->assertOk()->assertSee('name="folio"', false)->assertSee('Descargar reporte PDF')->assertDontSee('data-etiqueta="Folio">'.$primero->folio_publico, false);
        $this->get('/panel/administrador/reportes-y-consultas/pdf'.$args)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertDatabaseCount('canjes', 2);
    }

    public function test_editor_ofrece_especies_conjuntos_y_acciones_y_preserva_preferencias_previas(): void
    {
        $previas = ['animal'=>'ardilla', 'accesorios'=>['mochila','botella'], 'movimientos'=>false];
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR','ecopersonaje'=>$previas]);
        $vista = $this->actingAs($admin)->get('/mi-ecopersonaje')->assertOk()
            ->assertSee('data-movimientos="no"', false)->assertSee('data-anclaje="espalda"', false)->assertSee('data-animacion-personaje', false);
        foreach (['tortuga','mapache','zorro','ajolote','conejo','oso','panda','abeja','buho','capibara','ardilla','rana'] as $animal) {
            $vista->assertSee('data-animal="'.$animal.'"', false);
        }
        foreach (['jardinero','reciclador','explorador','cientifico','ecoheroe','naturalista'] as $conjunto) {
            $vista->assertSee('data-conjunto="'.$conjunto.'"', false);
        }
        $this->assertSame($previas, $admin->fresh()->ecopersonaje);
        $this->post('/mi-ecopersonaje', [
            'animal'=>'conejo','conjunto'=>'jardinero','equipamiento'=>['cabeza'=>'sombrero','ropa-y-equipo'=>'overol','objetos'=>'regadera'],
            'movimientos'=>0,
        ])->assertRedirect('/mi-ecopersonaje');
        $this->assertSame('conejo', $admin->fresh()->ecopersonaje['animal']);
        $this->assertEqualsCanonicalizing(['sombrero','overol','regadera'], $admin->fresh()->ecopersonaje['accesorios']);
    }
}
