<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\User;
use App\Mail\CorreoEcoSuma;
use Illuminate\Support\Facades\Mail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as UsuarioGoogle;
use Tests\TestCase;

final class Fase9Test extends TestCase
{
    use RefreshDatabase;

    private const CLAVE_PRUEBA = 'EcoSuma prueba 9 sin uso real';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google' => [
            'client_id' => 'cliente-pruebas',
            'client_secret' => 'solo-pruebas-automatizadas',
            'redirect' => 'http://127.0.0.1:8004/auth/google/callback',
        ]]);
    }

    public function test_acceso_de_administracion_y_acopio_con_identidades_vinculadas(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Sede de prueba', 'direccion' => 'Calle ficticia']);
        foreach (['ADMINISTRADOR' => null, 'ACOPIO' => $centro->id] as $rol => $sede) {
            $cuenta = User::factory()->create(['rol' => $rol, 'centro_id' => $sede, 'preferencias' => ['tema' => 'oscuro']]);
            $cuenta->forceFill(['google_subject' => 'google-'.$rol])->save();
            $this->simularGoogle('google-'.$rol, $cuenta->email);
            $this->flujo()->get('/auth/google/callback?state=estado-prueba&code=solo-pruebas&rol=CIUDADANO')
                ->assertRedirect('/panel/'.strtolower($rol));
            $this->assertAuthenticatedAs($cuenta);
            $this->assertSame(['tema' => 'oscuro'], $cuenta->fresh()->preferencias);
            $this->post('/cerrar-sesion')->assertRedirect('/iniciar-sesion');
        }
    }

    public function test_estado_invalido_cancelacion_y_configuracion_ausente(): void
    {
        $respuesta = $this->get('/auth/google/redirect');
        $respuesta->assertRedirect();
        parse_str((string) parse_url($respuesta->headers->get('Location'), PHP_URL_QUERY), $parametros);
        $this->assertSame('openid email', $parametros['scope']);
        $this->assertNotEmpty($parametros['state']);
        $this->assertSame('S256', $parametros['code_challenge_method']);
        $this->assertNotEmpty($parametros['code_challenge']);
        $this->get('/auth/google/callback?state=alterado')->assertSessionHasErrors('google');
        $this->flujo()->get('/auth/google/callback?state=estado-prueba&error=access_denied')
            ->assertSessionHasErrors(['google' => 'Se canceló el acceso con Google.']);
        $this->assertGuest();
        config(['services.google.client_id' => null]);
        $this->get('/iniciar-sesion')->assertOk()->assertDontSee('Continuar con Google');
        $this->get('/auth/google/redirect')->assertSessionHasErrors('google');
    }

    public function test_google_rechaza_identidades_inactivas_sin_centro_y_no_autorizadas(): void
    {
        $sinVinculo = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $inactiva = User::factory()->create(['rol' => 'ADMINISTRADOR', 'activo' => false]);
        $acopio = User::factory()->create(['rol' => 'ACOPIO']);
        $ciudadano = User::factory()->create();
        foreach ([$inactiva, $acopio, $ciudadano] as $cuenta) {
            $cuenta->forceFill(['google_subject' => 'identidad-'.$cuenta->id])->save();
        }
        $casos = [
            ['desconocida', 'desconocida@example.test', true],
            ['no-vinculada', $sinVinculo->email, true],
            ['no-verificada', $sinVinculo->email, false],
            [$inactiva->google_subject, $inactiva->email, true],
            [$acopio->google_subject, $acopio->email, true],
            [$ciudadano->google_subject, $ciudadano->email, true],
        ];
        foreach ($casos as [$sujeto, $correo, $verificado]) {
            $this->simularGoogle($sujeto, $correo, $verificado);
            $this->flujo()->get('/auth/google/callback?state=estado-prueba&code=solo-pruebas')
                ->assertRedirect('/iniciar-sesion')->assertSessionHasErrors('google');
            $this->assertGuest();
        }
        $this->assertDatabaseCount('users', 4);
    }

    public function test_vinculacion_requiere_contrasena_y_desvinculacion_con_confirmacion(): void
    {
        $cuenta = User::factory()->create(['rol' => 'ADMINISTRADOR', 'password' => self::CLAVE_PRUEBA]);
        $ajena = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $ajena->forceFill(['google_subject' => 'ocupado'])->save();
        $this->actingAs($cuenta)->from('/mi-perfil/seguridad')
            ->post('/auth/google/vincular', ['current_password' => 'incorrecta'])->assertSessionHasErrors('current_password');
        $this->post('/auth/google/vincular', ['current_password' => self::CLAVE_PRUEBA])->assertRedirect();
        $this->simularGoogle('ocupado', $cuenta->email);
        $this->flujo($cuenta->id)->get('/auth/google/callback?state=estado-prueba&code=solo-pruebas')
            ->assertSessionHasErrors('google');
        $this->assertNull($cuenta->fresh()->google_subject);
        $this->simularGoogle('libre', $ajena->email);
        $this->flujo($cuenta->id)->get('/auth/google/callback?state=estado-prueba&code=solo-pruebas')
            ->assertSessionHasErrors('google');
        Mail::assertNothingSent();
        $this->simularGoogle('libre', $cuenta->email);
        $this->flujo($cuenta->id)->get('/auth/google/callback?state=estado-prueba&code=solo-pruebas')
            ->assertRedirect('/mi-perfil/seguridad');
        $this->assertSame('libre', $cuenta->fresh()->google_subject);
        $this->flujo($cuenta->id)->get('/auth/google/callback?state=estado-prueba&code=solo-pruebas')->assertRedirect();
        Mail::assertSentCount(1);
        $this->delete('/auth/google/vinculo', ['current_password' => self::CLAVE_PRUEBA])->assertSessionHasErrors('confirmar');
        $this->delete('/auth/google/vinculo', ['current_password' => self::CLAVE_PRUEBA, 'confirmar' => '1'])
            ->assertRedirect('/mi-perfil/seguridad');
        $this->assertNull($cuenta->fresh()->google_subject);
        Mail::assertSentCount(2);
        Mail::assertSent(CorreoEcoSuma::class, fn ($correo) => $correo->hasTo($cuenta->email)
            && str_contains($correo->asunto, 'desvinculó'));
        $this->post('/cerrar-sesion');
        $this->post('/iniciar-sesion', ['email' => $cuenta->email, 'password' => self::CLAVE_PRUEBA])
            ->assertRedirect('/panel/administrador');
    }

    private function flujo(?int $usuario = null): self
    {
        return $this->withSession(['state' => 'estado-prueba',
            'ecosuma.google.flujo' => ['usuario' => $usuario, 'vence' => time() + 120]]);
    }

    private function simularGoogle(string $sujeto, string $correo, bool $verificado = true): void
    {
        $usuario = (new UsuarioGoogle)->setRaw(['email_verified' => $verificado])->map(['id' => $sujeto, 'email' => $correo]);
        $proveedor = new class($usuario) {
            public function __construct(private UsuarioGoogle $usuario) {}
            public function enablePKCE(): self { return $this; }
            public function user(): UsuarioGoogle { return $this->usuario; }
        };
        Socialite::swap(new class($proveedor) {
            public function __construct(private object $proveedor) {}
            public function driver(string $nombre): object { return $this->proveedor; }
        });
    }
}
