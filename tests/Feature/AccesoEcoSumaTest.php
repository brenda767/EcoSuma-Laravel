<?php

namespace Tests\Feature;

use App\Auth\IdentidadEcoSuma;
use App\Policies\AccesoEcoSumaPolicy;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccesoEcoSumaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake();
    }

    public function test_el_inicio_de_sesion_es_visible_y_esta_deshabilitado(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('El inicio de sesión aún no está disponible')
            ->assertSee('disabled')->assertSee(route('materiales.index'));
        $this->post(route('login.iniciar'), ['id' => 9, 'rol' => 'ADMINISTRADOR'])
            ->assertServiceUnavailable()->assertSessionMissing(IdentidadEcoSuma::SESSION_KEY);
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
        $this->withSession([IdentidadEcoSuma::SESSION_KEY => self::datos($rol)]);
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

    public function test_sesion_de_acopio_sin_centro_no_accede(): void
    {
        $datos = self::datos('ACOPIO');
        unset($datos['centro_id']);

        $this->withSession([IdentidadEcoSuma::SESSION_KEY => $datos])
            ->get(route('panel.acopio'))->assertRedirect(route('login'));
    }

    public function test_cerrar_sesion_borra_la_identidad_y_renueva_el_token(): void
    {
        $this->withSession([IdentidadEcoSuma::SESSION_KEY => self::datos('ACOPIO'), '_token' => 'token-anterior']);
        $idAnterior = session()->getId();

        $this->post(route('logout'))->assertRedirect(route('login'))
            ->assertSessionMissing(IdentidadEcoSuma::SESSION_KEY);
        $this->assertNotSame($idAnterior, session()->getId());
        $this->assertNotSame('token-anterior', session()->token());
        $this->get(route('panel.acopio'))->assertRedirect(route('login'));
        $this->get(route('logout'))->assertMethodNotAllowed();
    }

    public function test_los_post_de_sesion_requieren_csrf(): void
    {
        // En el entorno de PHPUnit el middleware omite la verificación por defecto.
        $this->app->instance('env', 'local');
        $this->withSession([IdentidadEcoSuma::SESSION_KEY => self::datos('CIUDADANO'), '_token' => 'token-valido']);

        $this->post(route('login.iniciar'))->assertStatus(419);
        $this->post(route('logout'))->assertStatus(419)->assertSessionHas(IdentidadEcoSuma::SESSION_KEY);
        $this->post(route('logout'), ['_token' => 'token-valido'])->assertRedirect(route('login'))
            ->assertSessionMissing(IdentidadEcoSuma::SESSION_KEY);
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
}
