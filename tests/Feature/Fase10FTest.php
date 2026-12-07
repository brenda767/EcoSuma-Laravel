<?php

namespace Tests\Feature;

use App\Models\Beneficio;
use App\Models\Canje;
use App\Models\CentroAcopio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class Fase10FTest extends TestCase
{
    use RefreshDatabase;

    public function test_busqueda_de_canjes_funciona_por_nombre_codigo_y_correo_sin_exponer_correo(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $primera = User::factory()->create(['name' => 'Elena Rivera', 'email' => 'primera@example.test']);
        $segunda = User::factory()->create(['name' => 'Elena Rivera', 'email' => 'segunda@example.test', 'activo' => false]);
        $sede = CentroAcopio::create(['nombre' => 'Sede de prueba', 'direccion' => 'Dirección de prueba']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $sede->id]);
        $ruta = '/gestion/canjes/ciudadanos?';
        $this->actingAs($admin)->getJson($ruta.http_build_query(['q' => 'Rivera Elena']))->assertOk()
            ->assertJsonCount(2)->assertJsonPath('0.codigo', $primera->codigo_ciudadano)->assertJsonPath('1.activo', false);
        $this->getJson($ruta.http_build_query(['q' => $segunda->codigo_ciudadano]))->assertOk()
            ->assertJsonPath('0.id', $segunda->public_id);
        $this->getJson($ruta.http_build_query(['q' => 'prime']))->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.saldo', 0)->assertDontSee($primera->email);
        $this->post('/panel/administrador/canjes', ['correo' => $primera->email, 'beneficio' => 1, 'solicitud' => Str::uuid()])
            ->assertSessionHasErrors('ciudadano');
        $this->actingAs($acopio)->getJson($ruta.'q=Rivera')->assertForbidden();
    }

    public function test_folio_publico_conserva_el_uuid_y_se_busca_en_el_historial_y_la_ficha(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $ciudadano = User::factory()->create();
        $beneficio = Beneficio::create(['nombre' => 'Beneficio de prueba', 'descripcion' => 'Beneficio de prueba', 'puntos' => 10, 'stock' => 0]);
        $canje = Canje::create(['usuario_id' => $ciudadano->id, 'beneficio_id' => $beneficio->id, 'puntos' => 10, 'operador_id' => $admin->id, 'solicitud' => Str::uuid()]);
        $uuid = $canje->folio;
        $this->assertTrue(Str::isUuid($uuid));
        $this->assertSame(sprintf('CAN-%04d', $canje->id), $canje->folio_publico);
        $this->actingAs($admin)->get('/panel/administrador/canjes?folio='.$canje->folio_publico)
            ->assertOk()->assertSee($canje->folio_publico)->assertDontSee($uuid);
        $this->get(route('panel.canje.detalle', $canje))->assertOk()->assertSee($canje->folio_publico)->assertSee($admin->name);
        $this->assertSame($uuid, $canje->fresh()->folio);

        $sede = CentroAcopio::create(['nombre' => 'Otro centro', 'direccion' => 'Dirección de prueba']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $sede->id]);
        $this->actingAs($acopio)->get(route('panel.canje.detalle', $canje))->assertNotFound();
    }

    public function test_otros_centros_es_solo_lectura_y_mi_centro_muestra_mapa(): void
    {
        $sede = CentroAcopio::create(['nombre' => 'Sede propia', 'direccion' => 'Dirección de prueba', 'latitud' => 20.08, 'longitud' => -98.38]);
        $otro = CentroAcopio::create(['nombre' => 'Sede vecina', 'direccion' => 'Dirección de prueba']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $sede->id]);
        $this->actingAs($acopio)->get('/panel/acopio/centros')->assertOk()->assertSee('Ubicación de mi centro')
            ->assertSee('Editar información')->assertSee('Sede propia');
        $this->get('/panel/acopio/centros?pestana=otros')->assertOk()
            ->assertSee('Sede vecina')->assertDontSee('Sede propia')->assertDontSee('Opciones de búsqueda')
            ->assertDontSee('Editar información');
        $this->post(route('gestion.centros.responsable.guardar', $otro), ['latitud' => 21, 'longitud' => -99])->assertForbidden();
        $this->assertNull($otro->fresh()->latitud);
    }
}
