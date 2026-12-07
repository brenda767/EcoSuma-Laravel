<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class RecuperacionKtorTest extends TestCase
{
    private const BASE = 'https://ktor.example.test';
    private const CORREO = 'personal@example.test';
    private const TOKEN = 'abcdef0123456789abcdef0123456789abcdef01234';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'services.ktor.operacion' => true,
            'services.ktor.url' => self::BASE,
            'services.google.client_id' => 'local-test-id',
            'services.google.client_secret' => 'local-test-secret',
            'services.google.redirect' => 'https://local.example.test/auth/google/callback',
        ]);
        Http::preventStrayRequests();
    }

    public function test_acceso_ktor_muestra_recuperacion_y_bloquea_rutas_google_y_enlaces_locales(): void
    {
        Http::fake();
        $this->get('/iniciar-sesion')->assertOk()->assertSee('¿Olvidaste tu contraseña?')
            ->assertSee(route('password.request'))->assertSee('name="password"', false)->assertDontSee('Continuar con Google');
        $this->get('/auth/google/redirect')->assertNotFound();
        $this->get('/auth/google/callback')->assertNotFound();
        $this->get('/restablecer-contrasena/token-local')->assertNotFound();
        $this->post('/restablecer-contrasena', ['token' => 'token-local'])->assertNotFound();
        $this->get('/operacion')->assertRedirect(route('login'));
        Http::assertNothingSent();
    }

    public function test_recupera_portal_por_codigo_y_envia_solo_los_campos_del_contrato_ktor(): void
    {
        Http::fake([
            self::BASE.'/api/auth/forgot-password' => Http::response(['success' => true, 'message' => 'Solicitud recibida']),
            self::BASE.'/api/auth/verify-code' => Http::response(['success' => true, 'message' => 'Código válido', 'resetToken' => self::TOKEN]),
            self::BASE.'/api/auth/reset-password' => Http::response(['success' => true, 'message' => 'Contraseña actualizada']),
        ]);

        $this->get('/recuperar-contrasena')->assertOk()->assertSee('Solicitar código')->assertDontSee('Guardar contraseña');
        $this->post('/recuperar-contrasena', ['email' => self::CORREO])->assertRedirect('/recuperar-contrasena')
            ->assertSessionHas('mensaje', 'Si el correo está registrado y la solicitud es válida, recibirás un código de recuperación.');
        $this->get('/recuperar-contrasena')->assertOk()->assertSee('name="codigo"', false);
        $this->post('/recuperar-contrasena/verificar', ['codigo' => '012345', 'email' => 'otra@example.test'])
            ->assertRedirect('/recuperar-contrasena')
            ->assertSessionHas('ecosuma.ktor.recuperacion', fn ($valor) => is_string($valor)
                && ! str_contains($valor, self::TOKEN) && ! str_contains($valor, self::CORREO));
        $this->get('/recuperar-contrasena')->assertOk()->assertSee('Guardar contraseña')
            ->assertDontSee(self::TOKEN)->assertDontSee('012345');

        $password = ' ClaveNueva9 ';
        $this->post('/recuperar-contrasena/restablecer', ['password' => $password, 'password_confirmation' => $password, 'resetToken' => 'ignorado'])
            ->assertRedirect('/iniciar-sesion')->assertSessionMissing('ecosuma.ktor.recuperacion')
            ->assertSessionMissing('ecosuma.ktor.web')->assertSessionHas('mensaje', 'Contraseña actualizada. Ya puedes iniciar sesión.');

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $peticion) => $peticion->method() === 'POST'
            && $peticion->url() === self::BASE.'/api/auth/forgot-password' && $peticion->data() === ['email' => self::CORREO]);
        Http::assertSent(fn (Request $peticion) => $peticion->method() === 'POST'
            && $peticion->url() === self::BASE.'/api/auth/verify-code'
            && $peticion->data() === ['email' => self::CORREO, 'codigo' => '012345']);
        Http::assertSent(fn (Request $peticion) => $peticion->method() === 'POST'
            && $peticion->url() === self::BASE.'/api/auth/reset-password'
            && $peticion->data() === ['resetToken' => self::TOKEN, 'nuevaPassword' => $password, 'confirmarPassword' => $password]);
    }

    public function test_rechaza_codigo_invalido_sin_guardarlo_y_requiere_el_paso_anterior(): void
    {
        Http::fake([
            self::BASE.'/api/auth/forgot-password' => Http::response(['success' => true]),
            self::BASE.'/api/auth/verify-code' => Http::response(['success' => false, 'message' => 'Detalle remoto'], 400),
        ]);

        $this->post('/recuperar-contrasena/restablecer', [
            'password' => 'ClaveNueva9', 'password_confirmation' => 'ClaveNueva9', 'resetToken' => self::TOKEN,
        ])->assertRedirect('/recuperar-contrasena');
        Http::assertNothingSent();
        $this->post('/recuperar-contrasena', ['email' => self::CORREO])->assertRedirect();
        $this->post('/recuperar-contrasena/verificar', ['codigo' => '012345'])
            ->assertRedirect('/recuperar-contrasena')->assertSessionHasErrors('recuperacion')->assertSessionMissing('_old_input.codigo');
        $this->get('/recuperar-contrasena')->assertOk()->assertSee('Verificar código')->assertDontSee('Guardar contraseña')
            ->assertDontSee('Detalle remoto');
        Http::assertSentCount(2);
    }

    public function test_no_anuncia_envio_si_ktor_no_acepta_la_solicitud(): void
    {
        Http::fake([self::BASE.'/api/auth/forgot-password' => Http::response(['success' => false, 'message' => 'Detalle remoto'], 503)]);
        $this->post('/recuperar-contrasena', ['email' => self::CORREO])->assertRedirect()
            ->assertSessionHasErrors('recuperacion')->assertSessionMissing('mensaje')->assertSessionMissing('ecosuma.ktor.recuperacion');
        Http::assertSentCount(1);
    }

    public function test_un_flujo_vencido_no_intenta_restablecer_ni_expone_el_token(): void
    {
        Http::fake([
            self::BASE.'/api/auth/forgot-password' => Http::response(['success' => true]),
            self::BASE.'/api/auth/verify-code' => Http::response(['success' => true, 'resetToken' => self::TOKEN]),
        ]);
        $this->post('/recuperar-contrasena', ['email' => self::CORREO])->assertRedirect();
        $this->post('/recuperar-contrasena/verificar', ['codigo' => '012345'])->assertRedirect();
        $this->travel(11)->minutes();
        $this->post('/recuperar-contrasena/restablecer', ['password' => 'ClaveNueva9', 'password_confirmation' => 'ClaveNueva9'])
            ->assertRedirect()->assertSessionMissing('ecosuma.ktor.recuperacion');
        Http::assertSentCount(2);
    }
}
