<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Fase10HTest extends TestCase
{
    use RefreshDatabase;

    public function test_acopio_exporta_sus_consultas_y_no_puede_exportar_reportes_administrativos(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Centro de prueba', 'direccion' => 'Dirección de prueba']);
        $operador = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $this->actingAs($operador);
        $ruta = '/panel/acopio/consultas-generales';
        $this->get($ruta.'?tipo=entregas')->assertOk()->assertSee($ruta.'/pdf');
        foreach (['usuarios', 'catalogo', 'entregas', 'aceptadas', 'pendientes', 'rechazadas', 'movimientos', 'beneficios', 'canjes', 'historial'] as $tipo) {
            $this->get($ruta.'/pdf?tipo='.$tipo.'&periodo=mes&por_pagina=25')->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
        }
        $this->get($ruta.'/pdf?tipo=campanas')->assertNotFound();
        $this->get('/panel/administrador/reportes/pdf')->assertForbidden();
    }

    public function test_ubicacion_compuesta_valida_rango_y_actualiza_solo_el_centro_asignado(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Centro asignado', 'direccion' => 'Calle de prueba']);
        $otro = CentroAcopio::create(['nombre' => 'Otro centro', 'direccion' => 'Dirección de prueba']);
        $operador = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $datos = ['nombre' => $centro->nombre, 'direccion' => $centro->direccion, 'colonia' => 'Centro', 'horario' => '8 a 14', 'telefono' => '5550000000'];
        $this->actingAs($operador)->get('/gestion/mi-centro')->assertOk()->assertSee('name="coordenadas"', false);
        $this->post('/gestion/mi-centro', $datos + ['coordenadas' => '20.0833, -98.3667', 'centro_id' => $otro->id])->assertRedirect();
        $this->assertEqualsWithDelta(20.0833, (float) $centro->fresh()->latitud, 0.0001);
        $this->assertEqualsWithDelta(-98.3667, (float) $centro->fresh()->longitud, 0.0001);
        $this->assertNull($otro->fresh()->latitud);
        $this->post('/gestion/mi-centro', $datos + ['coordenadas' => '91, 0'])->assertSessionHasErrors('coordenadas');
    }

    public function test_sugerencias_usan_el_directorio_sin_exponer_correos_y_colonias_conserva_su_tabla(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $persona = User::factory()->create(['name' => 'Ciudadana de prueba']);
        $this->actingAs($admin)->get('/ciudadanos?q='.$persona->codigo_ciudadano, ['X-EcoSuma-Sugerencias' => '1'])
            ->assertOk()->assertJsonPath('0.valor', $persona->codigo_ciudadano)->assertDontSee($persona->email);
        $this->get('/panel/administrador/reportes')->assertOk()->assertDontSee('Distribución de resultados')->assertSee('Descargar reporte PDF');
    }
}
