<?php

namespace Tests\Feature;

use App\Auth\IdentidadEcoSuma;
use App\Models\CentroAcopio;
use App\Models\User;
use App\Policies\AccesoEcoSumaPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccesoEcoSumaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake();
    }

    public function test_el_inicio_de_sesion_verifica_la_contrasena_y_no_acepta_el_rol_del_navegador(): void
    {
        $clave = fake()->password(16);
        $usuario = User::factory()->create(['password' => $clave]);
        $this->get(route('login'))->assertOk()->assertSee('Crear cuenta ciudadana');
        $this->post(route('login.iniciar'), ['email' => $usuario->email, 'password' => fake()->password(17)])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post(route('login.iniciar'), ['email' => $usuario->email, 'password' => $clave, 'rol' => 'ADMINISTRADOR'])
            ->assertRedirect(route('panel.ciudadano'));
        $this->assertAuthenticatedAs($usuario);
        Http::assertNothingSent();
    }

    public function test_visitantes_no_pueden_acceder_a_paneles_con_datos_del_navegador(): void
    {
        foreach (['ciudadano', 'acopio', 'administrador'] as $panel) {
            $this->get(route("panel.{$panel}", ['id' => 9, 'rol' => 'ADMINISTRADOR', 'centro_id' => 7]))
                ->assertRedirect(route('login'));
        }
        Http::assertNothingSent();
    }

    #[DataProvider('roles')]
    public function test_cada_rol_solo_accede_a_su_panel(string $rol, string $panel, string $titulo): void
    {
        $this->actingAs($this->usuario($rol));
        $this->get(route("panel.{$panel}"))->assertOk()->assertSee($titulo)->assertSee('Cerrar sesión');

        foreach (array_diff(['ciudadano', 'acopio', 'administrador'], [$panel]) as $otroPanel) {
            $this->get(route("panel.{$otroPanel}", ['rol' => strtoupper($otroPanel)]))->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public static function roles(): array
    {
        return [
            'ciudadano' => ['CIUDADANO', 'ciudadano', 'Panel ciudadano'],
            'acopio' => ['ACOPIO', 'acopio', 'Panel de acopio'],
            'administrador' => ['ADMINISTRADOR', 'administrador', 'Panel de administración'],
        ];
    }

    public function test_cuenta_de_acopio_sin_centro_no_accede(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'ACOPIO']))
            ->get(route('panel.acopio'))->assertForbidden();
    }

    public function test_cerrar_sesion_borra_la_identidad_y_renueva_el_token(): void
    {
        $this->actingAs($this->usuario('ACOPIO'))->withSession(['_token' => 'token-anterior']);
        $idAnterior = session()->getId();

        $this->post(route('logout'))->assertRedirect(route('login'))
            ->assertSessionMissing(IdentidadEcoSuma::SESSION_KEY);
        $this->assertGuest();
        $this->assertNotSame($idAnterior, session()->getId());
        $this->assertNotSame('token-anterior', session()->token());
        $this->get(route('panel.acopio'))->assertRedirect(route('login'));
        $this->get(route('logout'))->assertMethodNotAllowed();
    }

    public function test_los_post_de_sesion_requieren_csrf(): void
    {
        // En el entorno de PHPUnit el middleware omite la verificación por defecto.
        $this->app->instance('env', 'local');
        $this->actingAs($this->usuario('CIUDADANO'))->withSession(['_token' => 'token-valido']);

        $this->post(route('login.iniciar'))->assertStatus(419);
        $this->post(route('logout'))->assertStatus(419);
        $this->assertAuthenticated();
        $this->post(route('logout'), ['_token' => 'token-valido'])->assertRedirect(route('login'))
            ->assertSessionMissing(IdentidadEcoSuma::SESSION_KEY);
        $this->assertGuest();
    }

    public function test_las_politicas_delimitan_titular_centro_y_administracion(): void
    {
        $politica = new AccesoEcoSumaPolicy;
        $ciudadano = IdentidadEcoSuma::desdeSesion(self::datos('CIUDADANO'));
        $acopio = IdentidadEcoSuma::desdeSesion(self::datos('ACOPIO'));
        $administrador = IdentidadEcoSuma::desdeSesion(self::datos('ADMINISTRADOR'));

        $this->assertTrue($politica->consultarActividadPropia($ciudadano, 9));
        $this->assertFalse($politica->consultarActividadPropia($ciudadano, 10));
        $this->assertFalse($politica->consultarActividadPropia($administrador, 9));
        $this->assertTrue($politica->gestionarCentro($acopio, 7));
        $this->assertFalse($politica->gestionarCentro($acopio, 8));
        $this->assertFalse($politica->gestionarCentro($administrador, 7));
        $this->assertTrue($politica->consultarInformacionGeneral($administrador));
        $this->assertTrue($politica->crearPersonalAcopio($administrador));
        $this->assertFalse($politica->crearPersonalAcopio($ciudadano));
        $this->assertFalse($politica->crearPersonalAcopio($acopio));
    }

    private static function datos(string $rol): array
    {
        return ['id' => 9, 'nombre' => 'Identidad de prueba', 'rol' => $rol, 'centro_id' => $rol === 'ACOPIO' ? 7 : null];
    }

    private function usuario(string $rol): User
    {
        return User::factory()->create(['rol' => $rol, 'centro_id' => $rol === 'ACOPIO'
            ? CentroAcopio::query()->create(['nombre' => 'Centro de pruebas', 'direccion' => 'Dirección ficticia'])->id
            : null]);
    }
}
