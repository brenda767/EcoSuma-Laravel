<?php

namespace Tests\Feature;

use App\Auth\RolEcoSuma;
use App\Models\Beneficio;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Reciclaje;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperacionesEcoSumaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake();
    }

    public function test_flujo_persistente_desde_el_reciclaje_hasta_el_canje(): void
    {
        $centro = $this->centro('Centro propio');
        $otroCentro = $this->centro('Centro ajeno');
        $persona = User::factory()->create();
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $material = Material::query()->create(['nombre' => 'Papel local', 'categoria' => 'Papel', 'puntos_por_kg' => 10]);
        $beneficio = Beneficio::query()->create(['nombre' => 'Taller local', 'descripcion' => 'Una plaza', 'puntos' => 12, 'stock' => 1]);
        $ajeno = Reciclaje::query()->create(['usuario_id' => $persona->id, 'centro_id' => $otroCentro->id,
            'material_id' => $material->id, 'registrado_por' => $acopio->id, 'gramos' => 1000, 'tasa_por_kg' => 10]);

        $this->actingAs($acopio)->post('/panel/acopio/reciclajes', ['correo' => $persona->email, 'material' => $material->id, 'kilos' => '-1'])
            ->assertSessionHasErrors('kilos');
        $formulario = ['correo' => $persona->email, 'material' => $material->id, 'kilos' => '2.550',
            'centro_id' => $otroCentro->id, 'solicitud' => (string) Str::uuid()];
        $this->post('/panel/acopio/reciclajes', $formulario)
            ->assertRedirect('/panel/acopio/reciclajes');
        $this->post('/panel/acopio/reciclajes', $formulario)->assertRedirect('/panel/acopio/reciclajes');
        $this->post('/panel/acopio/reciclajes', array_replace($formulario, ['kilos' => '3']))->assertConflict();
        $this->assertDatabaseCount('reciclajes', 2);
        $entrega = Reciclaje::query()->latest('id')->firstOrFail();
        $this->assertSame($centro->id, $entrega->centro_id);
        $this->get('/panel/acopio/reciclajes')->assertOk()->assertDontSee('Centro ajeno')->assertSee('Registrar entrega');
        $this->patch('/panel/acopio/reciclajes/'.$ajeno->id, ['estado' => 'Validado'])->assertNotFound();
        $material->update(['puntos_por_kg' => 100]);
        $this->patch('/panel/acopio/reciclajes/'.$entrega->id, ['estado' => 'Validado'])->assertRedirect();
        $this->patch('/panel/acopio/reciclajes/'.$entrega->id, ['estado' => 'Validado'])->assertSessionHasErrors('entrega');
        $this->assertSame(25, $entrega->fresh()->puntos);
        $this->assertSame(25, (int) $persona->movimientos()->sum('puntos'));

        $solicitud = (string) Str::uuid();
        $this->actingAs($persona)->get('/panel/ciudadano/beneficios')->assertOk()->assertSee('Canjear');
        $this->post('/panel/ciudadano/canjes', ['beneficio' => $beneficio->id, 'solicitud' => $solicitud])
            ->assertRedirect('/panel/ciudadano/canjes');
        $this->post('/panel/ciudadano/canjes', ['beneficio' => $beneficio->id, 'solicitud' => $solicitud])->assertRedirect();
        $this->assertDatabaseCount('canjes', 1);
        $this->assertSame(0, $beneficio->fresh()->stock);
        $this->assertSame(13, (int) $persona->movimientos()->sum('puntos'));
        $this->post('/cerrar-sesion')->assertRedirect('/iniciar-sesion');
        $this->actingAs($persona->fresh())->get('/panel/ciudadano/canjes')->assertOk()->assertSee('Taller local');
        $this->get('/panel/ciudadano/ecopuntos')->assertOk()->assertSee('13')->assertSee('Canje');
        Http::assertNothingSent();
    }

    public function test_canje_sin_saldo_no_cambia_stock_y_los_datos_ajenos_se_excluyen(): void
    {
        $ciudadano = User::factory()->create();
        $otro = User::factory()->create();
        $beneficio = Beneficio::query()->create(['nombre' => 'Beneficio ajeno', 'descripcion' => 'Ejemplo', 'puntos' => 9, 'stock' => 2]);
        $otro->canjes()->create(['beneficio_id' => $beneficio->id, 'puntos' => 9, 'solicitud' => Str::uuid()]);
        $this->actingAs($ciudadano)->get('/panel/ciudadano/canjes')->assertOk()->assertDontSee('Beneficio ajeno');
        $this->post('/panel/ciudadano/canjes', ['beneficio' => $beneficio->id, 'solicitud' => (string) Str::uuid(), 'usuario_id' => $otro->id])
            ->assertSessionHasErrors('canje');
        $this->assertDatabaseCount('canjes', 1);
        $this->assertDatabaseCount('movimientos_ecopuntos', 0);
        $this->assertSame(2, $beneficio->fresh()->stock);
        $this->post('/panel/administrador/usuarios')->assertForbidden();
    }

    public function test_altas_fijan_los_roles_y_guardan_hashes(): void
    {
        $centro = $this->centro('Centro para personal');
        $clave = fake()->password(18);
        $this->post('/registro', ['name' => 'Vecina', 'email' => 'vecina@example.test', 'rol' => 'ADMINISTRADOR',
            'password' => $clave, 'password_confirmation' => $clave])->assertRedirect('/panel/ciudadano');
        $ciudadana = User::query()->where('email', 'vecina@example.test')->firstOrFail();
        $this->assertSame(RolEcoSuma::Ciudadano, $ciudadana->rol);
        $this->assertNotSame($clave, $ciudadana->password);
        $this->assertTrue(Hash::check($clave, $ciudadana->password));
        $this->actingAs(User::factory()->create(['rol' => 'ADMINISTRADOR']))
            ->post('/panel/administrador/usuarios', ['name' => 'Auxiliar', 'email' => 'auxiliar@example.test', 'rol' => 'ADMINISTRADOR',
                'centro_id' => $centro->id, 'password' => $clave, 'password_confirmation' => $clave])->assertRedirect('/panel/administrador/usuarios');
        $this->get('/panel/administrador/usuarios')->assertOk()->assertSee('Auxiliar');
        $this->get('/panel/administrador/reportes?estado=Validado')->assertOk()->assertSee('Kilogramos validados');
        $this->assertDatabaseHas('users', ['email' => 'auxiliar@example.test', 'rol' => 'ACOPIO', 'centro_id' => $centro->id]);
    }

    public function test_catalogos_publicos_leen_exclusivamente_la_base_local(): void
    {
        $centro = $this->centro('Centro local');
        $material = Material::query()->create(['nombre' => 'Cartón local', 'categoria' => 'Papel', 'puntos_por_kg' => 5]);
        $this->get('/materiales')->assertOk()->assertSee('Cartón local');
        $this->get('/materiales/'.$material->id)->assertOk();
        $this->get('/centros-acopio')->assertOk()->assertSee('Centro local');
        $this->get('/centros-acopio/'.$centro->id)->assertOk();
        $this->get('/centros-acopio/cercanos?latitud=20&longitud=-98')->assertOk()->assertSee('0.00 km');
        Http::assertNothingSent();
    }

    private function centro(string $nombre): CentroAcopio
    {
        return CentroAcopio::query()->create(['nombre' => $nombre, 'direccion' => 'Dirección de pruebas', 'latitud' => 20, 'longitud' => -98]);
    }
}
