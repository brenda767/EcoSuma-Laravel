<?php

namespace Tests\Feature;

use App\Mail\CorreoEcoSuma;
use App\Models\CentroAcopio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\PendingMail;
use Illuminate\Mail\Message;
use Symfony\Component\Mime\Email;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

final class Fase10Test extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'Clave-local-pruebas-10';
    private const NUEVA = 'Nueva-clave-pruebas-10';

    public function test_recuperacion_usa_cid_y_rechaza_un_enlace_expirado(): void
    {
        $usuario = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->post('/recuperar-contrasena', ['email' => $usuario->email])->assertRedirect();
        $this->post('/recuperar-contrasena', ['email' => $usuario->email])->assertRedirect();
        Mail::assertSentCount(1);

        $correo = Mail::sent(CorreoEcoSuma::class)->sole();
        $message = new Message(new Email);
        $html = view('correos.ecosuma', $correo->buildViewData() + compact('message'))->render();
        $this->assertStringContainsString('src="cid:', $html);
        $archivo = $message->getSymfonyMessage()->getAttachments()[0];
        $this->assertSame('inline', $archivo->getDisposition());
        $this->assertSame('jpeg', $archivo->getMediaSubtype());
        $this->assertStringContainsString('Cada acción suma', $html);
        $this->assertStringContainsString('Restablecer contraseña', $html);
        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();
        $this->post('/restablecer-contrasena', $this->datosClave($usuario, $correo))
            ->assertSessionHasErrors('email');
        Mail::assertSentCount(1);
    }

    public function test_bienvenida_acopio_y_acceso_de_ambos_perfiles(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Centro de prueba', 'direccion' => 'Calle de prueba']);
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $datos = ['name' => 'Operadora de prueba', 'email' => 'acopio@example.test', 'centro_id' => $centro->id];
        $this->actingAs($admin)->get('/iniciar-sesion')->assertRedirect('/panel/administrador');
        $this->post('/gestion/centros/personal', $datos)->assertRedirect('/panel/administrador/centros');
        $this->post('/gestion/centros/personal', $datos)->assertSessionHasErrors('email');

        $usuario = User::where('email', $datos['email'])->sole();
        $correo = Mail::sent(CorreoEcoSuma::class)->sole();
        $this->assertSame('Establecer mi contraseña', $correo->accion);
        $this->assertStringContainsString($centro->nombre, implode(' ', $correo->parrafos));
        $this->post('/cerrar-sesion')->assertRedirect();
        $this->post('/restablecer-contrasena', $this->datosClave($usuario, $correo))
            ->assertRedirect('/iniciar-sesion');
        $this->post('/restablecer-contrasena', $this->datosClave($usuario, $correo))->assertSessionHasErrors('email');
        $this->post('/iniciar-sesion', ['email' => $usuario->email, 'password' => self::NUEVA])
            ->assertRedirect('/panel/acopio');
        $this->get('/iniciar-sesion')->assertRedirect('/panel/acopio');
        $this->post('/gestion/centros/personal', $datos)->assertForbidden();
        Mail::assertSentCount(2);
    }

    public function test_cambio_de_correo_avisa_a_ambas_direcciones_una_sola_vez(): void
    {
        $usuario = User::factory()->create(['rol' => 'ADMINISTRADOR', 'email' => 'anterior@example.test']);
        $datos = ['name' => $usuario->name, 'email' => 'nuevo@example.test'];
        $this->actingAs($usuario)->post('/mi-perfil/cuenta', $datos)->assertRedirect('/mi-perfil/cuenta');
        $this->post('/mi-perfil/cuenta', $datos)->assertRedirect('/mi-perfil/cuenta');
        Mail::assertSent(CorreoEcoSuma::class, fn ($correo) => $correo->hasTo('anterior@example.test'));
        Mail::assertSent(CorreoEcoSuma::class, fn ($correo) => $correo->hasTo('nuevo@example.test'));
        Mail::assertSentCount(2);
    }

    public function test_fallo_smtp_no_revierte_el_cambio_de_contrasena(): void
    {
        $usuario = User::factory()->create(['rol' => 'ADMINISTRADOR', 'password' => self::CLAVE]);
        $pendiente = \Mockery::mock(PendingMail::class);
        $pendiente->shouldReceive('send')->once()->with(\Mockery::type(CorreoEcoSuma::class))
            ->andThrow(new TransportException('Fallo SMTP simulado'));
        Mail::shouldReceive('to')->once()->with($usuario->email)->andReturn($pendiente);

        $this->actingAs($usuario)->post('/mi-perfil/seguridad', [
            'current_password' => self::CLAVE, 'password' => self::NUEVA, 'password_confirmation' => self::NUEVA,
        ])->assertRedirect('/mi-perfil/seguridad');
        $this->assertTrue(Hash::check(self::NUEVA, $usuario->fresh()->password));
    }

    private function datosClave(User $usuario, CorreoEcoSuma $correo): array
    {
        return [
            'email' => $usuario->email,
            'token' => basename(parse_url($correo->enlace, PHP_URL_PATH)),
            'password' => self::NUEVA,
            'password_confirmation' => self::NUEVA,
        ];
    }
}
