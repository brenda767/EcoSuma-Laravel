<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Fase8DTest extends TestCase
{
    use RefreshDatabase;

    public function test_navegacion_refleja_la_sesion_y_el_rol(): void
    {
        $rutaPublica = 'id="eco-menu-publico"';
        $this->get('/')->assertOk()->assertSee($rutaPublica, false)->assertDontSee('id="eco-menu-lateral"', false);

        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->actingAs($admin)->get('/materiales')->assertOk()->assertDontSee($rutaPublica, false)
            ->assertSee('Menú de administración')->assertDontSee('Menú de acopio');
        $this->get('/panel/administrador/centros')->assertOk()->assertDontSee('Descargar PDF');
        $this->get('/panel/administrador/reportes-y-consultas')->assertOk()->assertSee('Descargar reporte PDF');

        $centro = CentroAcopio::create(['nombre' => 'Centro de prueba', 'direccion' => 'Dirección ficticia']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $this->actingAs($acopio)->get('/notificaciones')->assertOk()->assertSee('Menú de acopio')
            ->assertDontSee($rutaPublica, false)->assertDontSee('Menú de administración');
        $this->post('/cerrar-sesion')->assertRedirect();
        $this->get('/')->assertOk()->assertSee($rutaPublica, false);
    }

    public function test_persisten_mascota_tono_fondo_y_accesorios_nuevos(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $datos = ['animal' => 'capibara', 'color' => 'frio', 'fondo' => 'cielo', 'accesorios' => ['sombrero', 'chaleco', 'regadera']];
        $this->actingAs($admin)->post('/mi-ecopersonaje', $datos)->assertRedirect('/mi-ecopersonaje');
        $guardados = $admin->fresh()->ecopersonaje;
        $this->assertEquals($datos, $guardados);
        $this->get('/mi-ecopersonaje')->assertOk()->assertSee('data-fondo="cielo"', false)->assertSee('Capibara')->assertSee('Búho');
        $this->post('/mi-ecopersonaje', array_replace($datos, ['fondo' => 'ajeno']))->assertSessionHasErrors('fondo');
        $this->assertEquals($guardados, $admin->fresh()->ecopersonaje);
    }
}
