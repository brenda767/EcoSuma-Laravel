<?php

namespace Tests\Feature;

use App\Mail\CorreoEcoSuma;
use App\Models\CentroAcopio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

final class Fase10BTest extends TestCase
{
    use RefreshDatabase;

    public function test_ambos_roles_validan_enlaces_en_get_y_post(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Sede de prueba', 'direccion' => 'Dirección de prueba']);
        foreach (['ADMINISTRADOR' => null, 'ACOPIO' => $centro->id] as $rol => $centroId) {
            $cuenta = User::factory()->create(['rol' => $rol, 'centro_id' => $centroId]);
            $this->post('/recuperar-contrasena', ['email' => $cuenta->email])->assertRedirect();
            [$ruta, $datos] = $this->enlace($cuenta);
            $this->get($ruta)->assertOk()->assertSee('eco-reset-password');
            $this->post('/restablecer-contrasena', $datos)->assertRedirect('/iniciar-sesion');
            $this->get($ruta)->assertGone()->assertSee('Este enlace ya no es válido o ha sido utilizado')->assertDontSee('eco-reset-password');
            $this->post('/restablecer-contrasena', $datos)->assertSessionHasErrors('email');
        }
        Mail::assertSentCount(4);
    }

    public function test_centro_y_encargado_se_crean_juntos_y_reenvio_reemplaza_el_enlace(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->actingAs($admin)->get('/gestion/centros/nuevo')->assertOk()->assertSee('Información del encargado')->assertDontSee('name="centro_id"', false);
        $this->post('/gestion/centros', $this->centro())->assertRedirect('/panel/administrador/centros')
            ->assertSessionHas('mensaje', fn ($mensaje) => str_contains($mensaje, 'Invitación simulada'));
        $cuenta = User::where('email', 'acopio-10b@example.test')->sole();
        $this->assertTrue($cuenta->password_pending);
        $this->assertSame('simulado', $cuenta->invitation_delivery);
        $this->assertSame('ACOPIO', $cuenta->rol->value);
        $this->assertSame('Centro de prueba 10B', $cuenta->centro->nombre);
        $this->assertMatchesRegularExpression('/^CA-[0-9]+$/', $cuenta->centro->codigo_publico);
        [$anterior] = $this->enlace($cuenta);
        $reenvio = route('gestion.centros.encargados.reenviar', [$cuenta->centro, $cuenta->public_id], false);
        $otroCentro = CentroAcopio::create(['nombre' => 'Otra sede', 'direccion' => 'Dirección de prueba']);
        $this->post(route('gestion.centros.encargados.reenviar', [$otroCentro, $cuenta->public_id], false))->assertNotFound();
        $this->post($reenvio)->assertRedirect(route('gestion.centros.responsable', $cuenta->centro));
        Mail::assertSentCount(1);
        $this->travel(61)->seconds();
        $this->post($reenvio)->assertRedirect();
        Mail::assertSentCount(2);
        [$nuevo, $datos] = $this->enlace($cuenta);
        $this->get($anterior)->assertGone();
        $this->post('/cerrar-sesion')->assertRedirect();
        $cuenta->forceFill(['password' => $datos['password']])->save();
        $this->post('/iniciar-sesion', ['email' => $cuenta->email, 'password' => $datos['password']])->assertSessionHasErrors('email');
        $this->get($nuevo)->assertOk()->assertSee($cuenta->centro->nombre)->assertSee('Fortaleza aproximada');
        $this->post('/restablecer-contrasena', $datos)->assertRedirect('/iniciar-sesion');
        $this->assertFalse($cuenta->fresh()->password_pending);
        $this->assertTrue(Hash::check($datos['password'], $cuenta->fresh()->password));
        $this->post('/iniciar-sesion', ['email' => $cuenta->email, 'password' => $datos['password']])->assertRedirect('/panel/acopio');
        $this->get($nuevo)->assertGone();
    }

    public function test_listado_ofrece_un_alta_y_valida_coordenadas_y_correo_en_su_formulario(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->actingAs($admin)->get('/panel/administrador/centros')->assertOk()
            ->assertSee(route('gestion.centros.nuevo'))
            ->assertDontSee('Invitaciones pendientes')->assertDontSee('Agregar personal a un centro');
        $this->get('/gestion/centros/invitaciones')->assertNotFound();
        $this->get('/gestion/centros/nuevo')->assertOk()
            ->assertSee('Nombre del encargado del centro')
            ->assertSee('Correo electrónico de la persona encargada')
            ->assertDontSee('name="centro_id"', false)
            ->assertDontSee('name="password"', false)->assertDontSee('name="rol"', false);
        $datos = $this->centro();
        unset($datos['longitud']);
        $this->post('/gestion/centros', $datos)->assertSessionHasErrors('longitud');
        $this->assertDatabaseMissing('centros_acopio', ['nombre' => $datos['nombre']]);
        unset($datos['latitud']);
        $this->post('/gestion/centros', array_replace($datos, ['email' => $admin->email]))
            ->assertSessionHasErrors('email');
        $this->post('/gestion/centros', $datos)->assertRedirect('/panel/administrador/centros');
        $cuenta = User::where('email', $datos['email'])->sole();
        $this->assertSame('ACOPIO', $cuenta->rol->value);
        $this->assertSame($datos['nombre'], $cuenta->centro->nombre);
        $this->assertNull($cuenta->centro->latitud);
        Mail::assertSentCount(1);
    }

    public function test_el_enlace_expira_tambien_en_get(): void
    {
        $cuenta = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->post('/recuperar-contrasena', ['email' => $cuenta->email])->assertRedirect();
        [$ruta, $datos] = $this->enlace($cuenta);
        $this->travel(61)->minutes();
        $this->get($ruta)->assertGone()->assertDontSee('eco-reset-password');
        $this->post('/restablecer-contrasena', $datos)->assertSessionHasErrors('email');
    }

    public function test_error_al_guardar_encargado_revierte_centro(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        User::creating(function (User $usuario): void {
            if ($usuario->rol->value === 'ACOPIO') {
                throw new RuntimeException('Fallo de persistencia simulado');
            }
        });
        $this->actingAs($admin)->withoutExceptionHandling();
        try {
            $this->post('/gestion/centros', $this->centro());
            $this->fail('Se esperaba un fallo al guardar el encargado.');
        } catch (RuntimeException $error) {
            $this->assertSame('Fallo de persistencia simulado', $error->getMessage());
        }
        $this->assertDatabaseMissing('centros_acopio', ['nombre' => 'Centro de prueba 10B']);
        $this->assertDatabaseMissing('users', ['email' => 'acopio-10b@example.test']);
        Mail::assertNothingSent();
    }

    public function test_fallo_de_smtp_mantiene_la_invitacion_pendiente(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $pendiente = \Mockery::mock(PendingMail::class);
        $pendiente->shouldReceive('send')->once()->with(\Mockery::type(CorreoEcoSuma::class))->andThrow(new TransportException('Fallo simulado'));
        Mail::shouldReceive('to')->once()->with('acopio-10b@example.test')->andReturn($pendiente);

        $this->actingAs($admin)->post('/gestion/centros', $this->centro())
            ->assertRedirect('/panel/administrador/centros')->assertSessionHas('mensaje', fn ($mensaje) => str_contains($mensaje, 'invitación sigue pendiente'));
        $this->assertDatabaseHas('users', ['email' => 'acopio-10b@example.test', 'password_pending' => true, 'invitation_delivery' => 'error']);
        $cuenta = User::where('email', 'acopio-10b@example.test')->sole();
        $this->get(route('gestion.centros.responsable', $cuenta->centro, false))->assertOk()->assertSee('Error de envío')->assertSee('Pendiente de establecer contraseña')->assertSee('Reenviar correo de bienvenida');
    }

    public function test_ciudadanos_pagina_sin_renumerar_identificadores_y_respeta_roles(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $centro = CentroAcopio::create(['nombre' => 'Centro A', 'direccion' => 'Dirección de prueba']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        User::factory()->count(25)->create(['name' => 'Alfa']);
        $ciudadano = User::factory()->create(['name' => 'Zeta', 'activo' => false]);
        $codigo = $ciudadano->codigo_ciudadano;

        $this->actingAs($admin)->get('/ciudadanos?por_pagina=25&page=2')->assertOk()->assertSee('<td>26</td>', false)->assertSee($codigo);
        $this->get('/ciudadanos?q='.$codigo)->assertOk()->assertSee($codigo)->assertDontSee('Registrar ciudadano');
        $ficha = '/ciudadanos/'.$ciudadano->public_id;
        $this->get($ficha)->assertOk()->assertSee($ciudadano->email)->assertSee('Historial de EcoPuntos');
        $this->get('/gestion/ciudadanos/nuevo')->assertForbidden();
        $this->actingAs($acopio)->get('/ciudadanos')->assertOk()->assertSee('Registrar ciudadano')->assertDontSee($ciudadano->email);
        $this->get($ficha)->assertOk()->assertDontSee($ciudadano->email)->assertDontSee('Historial de EcoPuntos');
        $this->get('/gestion/ciudadanos/nuevo')->assertOk()->assertSee('Volver a Ciudadanos');
        $this->actingAs($ciudadano)->get('/ciudadanos')->assertForbidden();
        $this->assertSame($codigo, $ciudadano->fresh()->codigo_ciudadano);
    }

    public function test_campana_deja_pendientes_hasta_abrir_un_aviso_propio(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $otro = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $aviso = $admin->notifications()->create([
            'id' => Str::uuid(), 'type' => 'prueba', 'data' => ['tipo' => 'sistema.aviso', 'mensaje' => 'Aviso de prueba'],
        ]);
        $this->actingAs($admin)->getJson('/notificaciones/recientes')->assertJsonPath('total', 1)->assertJsonPath('recientes.0.leida', false);
        $this->actingAs($otro)->post(route('notificaciones.leer', $aviso, false))->assertNotFound();
        $this->actingAs($admin)->post(route('notificaciones.leer', $aviso, false))->assertStatus(303);
        $this->getJson('/notificaciones/recientes')->assertJsonPath('total', 0)->assertJsonPath('recientes.0.leida', true);
    }

    private function enlace(User $cuenta): array
    {
        $correo = Mail::sent(CorreoEcoSuma::class, fn ($correo) => $correo->hasTo($cuenta->email) && $correo->enlace)->last();
        $ruta = parse_url($correo->enlace, PHP_URL_PATH);
        $clave = 'Clave-local-de-pruebas-10b';

        return [$ruta.'?'.http_build_query(['email' => $cuenta->email]), [
            'email' => $cuenta->email, 'token' => basename($ruta), 'password' => $clave, 'password_confirmation' => $clave,
        ]];
    }

    private function centro(): array
    {
        return ['nombre' => 'Centro de prueba 10B', 'direccion' => 'Dirección de prueba', 'colonia' => 'Colonia de prueba',
            'horario' => '09:00–18:00', 'telefono' => '5550000000', 'latitud' => 19, 'longitud' => -98,
            'responsable' => 'Encargada de prueba', 'email' => 'acopio-10b@example.test'];
    }
}
