<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

final class Fase10ETest extends TestCase
{
    use RefreshDatabase;

    public function test_portada_publica_y_redireccion_de_personal_autorizado(): void
    {
        $this->get('/')->assertOk()->assertSee('EcoSuma Móvil');
        $centro = CentroAcopio::create(['nombre' => 'Centro de prueba', 'direccion' => 'Dirección de prueba']);
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $pendiente = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id, 'password_pending' => true]);
        $this->actingAs($admin)->get('/')->assertRedirect('/panel/administrador');
        $this->actingAs($acopio)->get('/')->assertRedirect('/panel/acopio');
        $this->actingAs($pendiente)->get('/')->assertOk()->assertSee('EcoSuma Móvil');
    }

    public function test_recuperacion_de_otra_cuenta_se_mantiene_independiente(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR', 'name' => 'Nombre privado de otra cuenta']);
        $centro = CentroAcopio::create(['nombre' => 'Centro de prueba', 'direccion' => 'Dirección de prueba']);
        $encargado = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id, 'password_pending' => true]);
        $token = Password::createToken($encargado);
        $url = route('password.reset', ['token' => $token, 'email' => $encargado->email], false);

        $this->actingAs($admin)->get($url)->assertOk()->assertSee('Establecer contraseña')
            ->assertSee($centro->nombre)->assertDontSee($admin->name)->assertDontSee('eco-menu-lateral');
        $clave = 'Frase segura de prueba 10E';
        $this->post('/restablecer-contrasena', [
            'email' => $encargado->email, 'token' => $token, 'password' => $clave, 'password_confirmation' => $clave,
        ])->assertRedirect('/recuperar-contrasena');
        $this->assertAuthenticatedAs($admin);
        $this->get($url)->assertGone()->assertDontSee('eco-menu-lateral')->assertDontSee($admin->name);
    }

    public function test_directorio_integrado_respeta_los_roles_y_conserva_el_reporte_general(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $centro = CentroAcopio::create(['nombre' => 'Centro de prueba', 'direccion' => 'Dirección de prueba']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'name' => 'Persona encargada de prueba', 'centro_id' => $centro->id]);
        $ciudadano = User::factory()->create(['name' => 'Persona ciudadana de prueba']);

        $this->actingAs($admin)->get('/ciudadanos?directorio=personas&q=Persona')->assertOk()
            ->assertSee($acopio->name)->assertSee($ciudadano->name);
        $this->get('/panel/administrador/reportes-y-consultas?tipo=usuarios')->assertOk()
            ->assertSee('Ciudadanos registrados')->assertDontSee('Abrir directorio de personas')
            ->assertDontSee($ciudadano->name)->assertDontSee($ciudadano->email);
        $this->actingAs($acopio)->get('/ciudadanos?directorio=personas&q=Persona')->assertOk()
            ->assertSee($ciudadano->name)->assertDontSee($acopio->email)->assertDontSee('Directorio de personas');
    }

    public function test_mapa_publico_y_selector_solo_usan_coordenadas_autorizadas(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Centro publicado', 'direccion' => 'Dirección de prueba', 'latitud' => 20.083, 'longitud' => -98.367]);
        CentroAcopio::create(['nombre' => 'Centro inactivo privado', 'direccion' => 'Dirección de prueba', 'latitud' => 20.1, 'longitud' => -98.4, 'activo' => false]);
        $this->get('/centros-acopio')->assertOk()->assertSee('data-eco-mapa="centros"', false)
            ->assertSee('20.083')->assertDontSee('Centro inactivo privado');
        $this->get('/centros-acopio/cercanos?latitud=20.08&longitud=-98.37')->assertOk()->assertSee('km');

        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->actingAs($admin)->get('/gestion/centros/nuevo')->assertOk()->assertSee('data-eco-mapa="selector"', false);
        $this->get(route('gestion.centros.responsable', $centro))->assertOk()->assertSee('data-eco-mapa="selector"', false);
        $datos = ['responsable' => 'Encargado', 'nombre' => $centro->nombre, 'direccion' => $centro->direccion,
            'colonia' => 'Colonia de prueba', 'horario' => '08:00 a 12:00', 'telefono' => '5550001010',
            'latitud' => 20.0854, 'longitud' => -98.3657];
        $this->post(route('gestion.centros.responsable.guardar', $centro), $datos)->assertRedirect('/panel/administrador/centros');
        $this->assertSame(20.0854, $centro->fresh()->latitud);
        $this->assertSame(-98.3657, $centro->fresh()->longitud);
    }
}
