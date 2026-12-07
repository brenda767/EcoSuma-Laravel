<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\Taller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class Fase10ITest extends TestCase
{
    use RefreshDatabase;

    public function test_los_centros_operativos_conservan_sus_acciones_y_los_filtros_viven_en_reportes(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Centro de prueba', 'direccion' => 'Calle de prueba']);
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->actingAs($admin)->get('/panel/administrador/centros')->assertOk()
            ->assertSee($centro->codigo_publico)->assertSee('Registrar centro')->assertSee('Ver o editar centro')
            ->assertDontSee('name="ubicacion"', false)->assertDontSee('Descargar reporte PDF');
        $this->get('/panel/administrador/reportes-y-consultas?tipo=centros')->assertOk()
            ->assertSee('name="ubicacion"', false)->assertSee('name="codigo_centro"', false)->assertSee('Descargar reporte PDF');
    }

    public function test_talleres_sinteticos_se_identifican_y_su_formulario_no_se_promueve(): void
    {
        $url = 'https://docs.google.com/forms/d/FixtureAutomatizada/viewform';
        $taller = Taller::create([
            'nombre' => 'Preparación de composta', 'descripcion' => 'Actividad para pruebas visuales',
            'fecha' => today()->addDay(), 'horario' => '10:00', 'ubicacion' => 'Aula', 'cupo' => 10,
            'estado' => 'Publicado', 'formulario' => $url,
        ]);
        DB::table('ecosuma_lotes_sinteticos')->insert([
            'clave' => 'fixture-10i', 'resumen' => json_encode(['talleres' => [$taller->id]], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
        $this->get('/actividades/talleres')->assertOk()->assertSee($taller->nombre)
            ->assertSee('Actividad de prueba')->assertDontSee($url);
        $this->get('/')->assertOk()->assertSee('Descubre EcoSuma Móvil')
            ->assertSee('Cómo funciona EcoSuma')->assertDontSee('Próximamente disponible');
    }
}
