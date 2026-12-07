<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\Taller;
use App\Models\User;
use App\Mail\CorreoEcoSuma;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class Fase8BTest extends TestCase
{
    use RefreshDatabase;

    public function test_acopio_registra_solo_ciudadanos_y_solo_edita_su_centro(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Centro propio', 'direccion' => 'Calle de prueba', 'responsable' => 'Titular original']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $this->actingAs($acopio)->post('/gestion/ciudadanos', [
            'name' => 'Ciudadana de prueba', 'email' => 'ciudadana@example.test', 'colonia' => 'Jardines',
            'rol' => 'ADMINISTRADOR', 'public_id' => $acopio->public_id, 'centro_id' => $centro->id,
        ])->assertRedirect('/ciudadanos');
        $persona = User::where('email', 'ciudadana@example.test')->sole();
        $this->assertSame('CIUDADANO', $persona->rol->value);
        $this->assertNull($persona->centro_id);
        $this->assertNotSame($persona->public_id, $acopio->public_id);
        $this->post('/gestion/centros')->assertForbidden();
        $this->post('/gestion/programas/talleres')->assertForbidden();
        $this->post('/gestion/programas/campanas')->assertForbidden();
        $this->post('/gestion/programas/beneficios')->assertForbidden();
        $this->get('/panel/administrador/usuarios/pdf')->assertForbidden();
        $this->post('/gestion/mi-centro', [
            'nombre' => 'Nuevo nombre', 'direccion' => 'Calle de prueba', 'colonia' => 'Otra colonia',
            'horario' => '09:00–13:00', 'telefono' => '5550000101', 'latitud' => 19, 'longitud' => -98,
            'responsable' => 'Responsable actualizado',
        ])->assertRedirect('/panel/acopio/centros');
        $this->assertSame('Responsable actualizado', $centro->fresh()->responsable);
        $this->assertSame($acopio->name, $acopio->fresh()->name);
        $this->assertSame('Nuevo nombre', $centro->fresh()->nombre);
    }

    public function test_perfil_persiste_y_pdf_usa_el_filtro_ciudadano(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        User::factory()->create(['name' => 'Persona Jardín', 'colonia' => 'Jardines']);
        User::factory()->create(['name' => 'Persona Bosque', 'colonia' => 'Bosques']);
        $this->actingAs($admin)->post('/mi-ecopersonaje', ['animal' => 'ajolote', 'accesorios' => ['planta', 'lentes']])
            ->assertRedirect('/mi-ecopersonaje');
        $this->post('/cerrar-sesion')->assertRedirect();
        $admin->refresh();
        $this->assertSame(['animal' => 'ajolote', 'accesorios' => ['planta', 'lentes']], $admin->ecopersonaje);
        $this->actingAs($admin)->get('/mi-ecopersonaje')->assertOk()->assertSee('Ajolote');
        $this->get('/panel/administrador/usuarios?colonia=Jardines')->assertOk()->assertSee('Persona Jardín')->assertDontSee('Persona Bosque');
        $reporte = $this->get('/panel/administrador/usuarios/pdf?colonia=Jardines');
        $reporte->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $reporte->getContent());
    }

    public function test_recuperacion_responde_igual_y_el_enlace_funciona_una_sola_vez(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $persona = User::factory()->create();
        foreach ([$admin->email, $persona->email, 'ausente@example.test'] as $correo) {
            $this->from('/recuperar-contrasena')->post('/recuperar-contrasena', ['email' => $correo])
                ->assertRedirect('/recuperar-contrasena')
                ->assertSessionHas('mensaje', 'Si el correo corresponde a una cuenta de personal activa, recibirás un enlace temporal.');
        }
        Mail::assertSentCount(1);
        $aviso = Mail::sent(CorreoEcoSuma::class, fn ($correo) => $correo->hasTo($admin->email))->sole();
        $token = basename(parse_url($aviso->enlace, PHP_URL_PATH));
        $clave = 'Clave-Ficticia-Unica-2026';
        $datos = ['token' => $token, 'email' => $admin->email, 'password' => $clave, 'password_confirmation' => $clave];
        $this->post('/restablecer-contrasena', $datos)->assertRedirect('/iniciar-sesion');
        $this->assertTrue(Hash::check($clave, $admin->fresh()->password));
        $this->post('/restablecer-contrasena', $datos)->assertSessionHasErrors('email');
    }

    public function test_solo_programas_publicados_y_vigentes_aparecen_en_la_web(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $taller = ['nombre' => 'Taller interno', 'descripcion' => 'Taller ficticio', 'fecha' => today()->toDateString(),
            'horario' => '10:00', 'ubicacion' => 'Aula ficticia', 'cupo' => 12];
        $this->actingAs($admin)->post('/gestion/programas/talleres', $taller + [
            'estado' => 'Publicado', 'formulario' => 'https://docs.google.com.example.test/forms/d/falso/viewform',
        ])->assertSessionHasErrors('formulario');
        $this->post('/gestion/programas/talleres', $taller + ['estado' => 'Borrador'])->assertRedirect('/panel/administrador/talleres');
        $id = Taller::query()->sole()->id;
        $this->get('/actividades/talleres')->assertOk()->assertDontSee('Taller interno');
        $this->post('/gestion/programas/talleres/'.$id, $taller + [
            'estado' => 'Publicado', 'formulario' => 'https://docs.google.com/forms/d/FixtureAutomatizada/viewform',
        ])->assertRedirect('/panel/administrador/talleres');
        $this->get('/actividades/talleres')->assertOk()->assertSee('Taller interno');
        $this->post('/gestion/programas/campanas', ['nombre' => 'Campaña visible', 'descripcion' => 'Campaña ficticia',
            'estado' => 'Publicado', 'desde' => today()->toDateString(), 'hasta' => today()->addDay()->toDateString(),
        ])->assertRedirect('/panel/administrador/campanas');
        $this->get('/actividades/campanas')->assertOk()->assertSee('Campaña visible');
    }
}
