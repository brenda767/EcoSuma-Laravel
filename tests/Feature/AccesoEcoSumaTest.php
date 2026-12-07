<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\User;
use Database\Seeders\EcoSumaDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AccesoEcoSumaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_solo_personal_autorizado_inicia_sesion_y_los_ciudadanos_se_conservan(): void
    {
        $clave = fake()->password(16);
        $ciudadano = User::factory()->create(['password' => $clave]);
        $administrador = User::factory()->create(['rol' => 'ADMINISTRADOR', 'password' => $clave]);
        $centro = CentroAcopio::query()->create(['nombre' => 'Sede de pruebas', 'direccion' => 'Ficticia']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id, 'password' => $clave]);
        $this->get('/iniciar-sesion')->assertOk()->assertDontSee('Crear cuenta ciudadana');
        $this->get('/registro')->assertNotFound();
        $this->post('/registro')->assertNotFound();
        $this->get('/panel/ciudadano')->assertNotFound();
        $this->post('/panel/ciudadano/canjes')->assertNotFound();
        $this->get('/demo')->assertNotFound();

        $this->post('/iniciar-sesion', ['email' => $ciudadano->email, 'password' => $clave, 'rol' => 'ADMINISTRADOR'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['id' => $ciudadano->id, 'rol' => 'CIUDADANO']);
        $this->actingAs($ciudadano)->get('/panel/acopio')->assertForbidden();
        $this->get('/panel/administrador')->assertForbidden();
        $this->post('/cerrar-sesion')->assertRedirect('/iniciar-sesion');

        foreach ([$administrador, $acopio] as $usuario) {
            $this->post('/iniciar-sesion', ['email' => $usuario->email, 'password' => $clave])
                ->assertRedirect('/panel/'.strtolower($usuario->rol->value));
            $this->assertAuthenticatedAs($usuario);
            $this->post('/cerrar-sesion')->assertRedirect('/iniciar-sesion');
            $this->assertGuest();
        }
    }

    public function test_sesiones_y_operaciones_no_aceptan_roles_enviados_por_el_navegador(): void
    {
        $this->get('/panel/administrador?rol=ADMINISTRADOR')->assertRedirect('/iniciar-sesion');
        $this->get('/panel/acopio')->assertRedirect('/iniciar-sesion');
        $this->actingAs(User::factory()->create(['rol' => 'ACOPIO']))->get('/panel/acopio')->assertForbidden();
        $this->actingAs(User::factory()->create(['rol' => 'ADMINISTRADOR']));
        $this->post('/panel/acopio/reciclajes')->assertForbidden();
        $this->patch('/panel/acopio/reciclajes/1')->assertForbidden();
        $this->post('/panel/acopio/canjes')->assertStatus(405);
        $this->put('/panel/acopio/materiales')->assertForbidden();
        $this->get('/cerrar-sesion')->assertMethodNotAllowed();
    }

    public function test_cierre_de_sesion_invalida_el_id_y_exige_csrf(): void
    {
        $this->app->instance('env', 'local');
        $this->actingAs(User::factory()->create(['rol' => 'ADMINISTRADOR']))->withSession(['_token' => 'token-valido']);
        $idAnterior = session()->getId();
        $this->post('/cerrar-sesion')->assertStatus(419);
        $this->assertAuthenticated();
        $this->post('/cerrar-sesion', ['_token' => 'token-valido'])->assertRedirect('/iniciar-sesion');
        $this->assertGuest();
        $this->assertNotSame($idAnterior, session()->getId());
        $this->assertNotSame('token-valido', session()->token());
    }

    public function test_el_seeder_se_bloquea_fuera_del_entorno_local(): void
    {
        $this->app->instance('env', 'production');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Se requiere MySQL local');
        app(EcoSumaDemoSeeder::class)->run();
    }
}
