<?php

namespace Tests\Feature;

use App\Auth\IdentidadEcoSuma;
use Database\Seeders\EcoSumaDemoSeeder;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class DemostracionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->app->instance('env', 'local');
        config(['ecosuma.demo' => true]);
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->withSession(['_token' => 'csrf-demo-pruebas']);
        Http::preventStrayRequests();
        Http::fake();
    }

    public function test_la_demostracion_requiere_entorno_local_flag_y_loopback(): void
    {
        $this->get('/demo')->assertOk()->assertSee('Demostración local');
        config(['ecosuma.demo' => false]);
        $this->get('/demo')->assertNotFound();
        config(['ecosuma.demo' => true]);
        $this->app->instance('env', 'production');
        $this->get('/demo')->assertNotFound();
        $this->put('/demo/reciclajes/303', ['_token' => session()->token()])->assertMethodNotAllowed();

        $this->app->instance('env', 'local');
        $this->get('http://ecosuma.example.test/demo')->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.25'])->get('/demo')->assertNotFound();
    }

    public function test_el_seeder_de_demostracion_se_bloquea_fuera_del_entorno_local(): void
    {
        $this->app->instance('env', 'production');
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.database' => 'ecosuma_laravel',
            'database.connections.mysql.port' => 1,
            'database.connections.mysql.username' => 'no_connection',
            'database.connections.mysql.password' => '',
            'database.connections.mysql.url' => null,
            'database.connections.mysql.unix_socket' => '',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Se requiere MySQL local');
        app(EcoSumaDemoSeeder::class)->run();
    }

    public function test_ciudadano_puede_consultar_solo_su_actividad_y_no_obtiene_una_sesion_real(): void
    {
        $this->get('/demo/panel')->assertRedirect('/demo');
        $this->post('/demo/perfil/ciudadano')->assertStatus(419);
        $this->elegir('ciudadano');
        $this->get('/demo/panel')->assertOk()->assertSee('Panel de Ciudadano');
        $this->get('/demo/panel/reciclajes')->assertOk()->assertSee('#301')->assertDontSee('#304');
        $this->get('/demo/panel/ecopuntos')->assertOk()->assertSee('EcoPuntos disponibles')->assertSee('73');
        $this->get('/demo/panel/beneficios')->assertOk()->assertSee('Taller de huerto');
        $this->get('/demo/panel/canjes')->assertOk()->assertSee('Completado');
        $this->get('/demo/panel/usuarios?rol=ADMINISTRADOR')->assertForbidden();
        $this->post('/demo/reciclajes', ['_token' => session()->token()])->assertForbidden();
        $this->get('/panel/ciudadano')->assertRedirect('/iniciar-sesion')->assertSessionMissing(IdentidadEcoSuma::SESSION_KEY);
        Http::assertNothingSent();
    }

    public function test_acopio_registra_y_resuelve_entregas_solo_en_su_centro(): void
    {
        $this->elegir('acopio');
        $this->get('/demo/panel/reciclajes')->assertOk()->assertSee('#303')->assertDontSee('#302')->assertDontSee('#304');
        $this->post('/demo/reciclajes', ['_token' => session()->token(), 'ciudadano' => 999, 'material' => 'Otro', 'kilos' => 0])
            ->assertSessionHasErrors(['ciudadano', 'material', 'kilos']);
        $this->post('/demo/reciclajes', ['_token' => session()->token(), 'ciudadano' => 101, 'material' => 'Papel', 'kilos' => '2.50', 'centro_id' => 12])
            ->assertRedirect('/demo/panel/reciclajes');
        $this->get('/demo/panel/reciclajes')->assertOk()->assertSee('#305')->assertSee('Aula Verde')->assertDontSee('Patio Circular');
        $this->patch('/demo/reciclajes/304', ['_token' => session()->token(), 'estado' => 'Validado'])->assertForbidden();
        $this->patch('/demo/reciclajes/305', ['_token' => session()->token(), 'estado' => 'Validado'])->assertRedirect();
        $this->patch('/demo/reciclajes/305', ['_token' => session()->token(), 'estado' => 'Rechazado'])->assertConflict();
        $this->patch('/demo/reciclajes/303', ['_token' => session()->token(), 'estado' => 'Rechazado'])->assertRedirect();
        $this->elegir('ciudadano');
        $this->get('/demo/panel/ecopuntos')->assertOk()->assertSee('93');
        $this->get('/demo/panel/reciclajes?estado=Rechazado')->assertOk()->assertSee('#303')->assertDontSee('#305');
        Http::assertNothingSent();
    }

    public function test_administrador_filtra_reportes_y_agrega_solo_personal_ficticio(): void
    {
        $this->elegir('administrador');
        $this->get('/demo/panel/consultas?q=Patio&estado=Pendiente')->assertOk()->assertSee('#304')->assertDontSee('#302')->assertDontSee('#303');
        $this->get('/demo/panel/reportes')->assertOk()->assertSee('Kilogramos validados por centro')->assertSee('10.5');
        $this->get('/demo/panel/usuarios')->assertOk()->assertSee('Agregar personal de acopio ficticio');

        $form = ['_token' => session()->token(), 'nombre' => 'Personal Demo', 'correo' => 'nuevo@example.test', 'centro' => 12, 'rol' => 'ADMINISTRADOR'];
        $this->post('/demo/usuarios', array_replace($form, ['correo' => 'persona@example.com']))->assertSessionHasErrors('correo');
        $this->post('/demo/usuarios', $form)->assertRedirect('/demo/panel/usuarios');
        $this->post('/demo/usuarios', $form)->assertSessionHasErrors('correo');
        $this->get('/demo/panel/usuarios')->assertOk()->assertSee('Personal Demo')->assertSee('Patio Circular');
        $this->assertSame('ACOPIO', collect(session('ecosuma.demo.datos.usuarios'))->last()['rol']);
        $this->post('/demo/reciclajes', ['_token' => session()->token()])->assertForbidden();
        $this->post('/demo/salir', ['_token' => session()->token()])->assertRedirect('/demo')
            ->assertSessionMissing('ecosuma.demo');
        Http::assertNothingSent();
    }

    private function elegir(string $perfil): void
    {
        $this->post("/demo/perfil/{$perfil}", ['_token' => session()->token()])->assertRedirect('/demo/panel');
    }
}
