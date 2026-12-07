<?php

namespace Tests\Feature;

use App\Mail\CorreoEcoSuma;
use App\Models\Beneficio;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Reciclaje;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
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

    public function test_acopio_solo_opera_con_materiales_y_entregas_de_su_centro_y_separa_unidades(): void
    {
        $centro = $this->centro('Sede propia');
        $ajeno = $this->centro('Sede ajena');
        $actor = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $ciudadano = User::factory()->create();
        $pet = $this->material('PET', 14);
        $pieza = $this->material('Equipo', 0, 'pieza', 7);
        $centro->materiales()->attach($pet->id);
        $ajeno->materiales()->attach($pieza->id);

        $this->actingAs($actor)->get('/panel/acopio/reciclajes')->assertOk()->assertSee('PET')->assertDontSee('Equipo');
        $datos = ['correo' => $ciudadano->email, 'material' => $pieza->id, 'cantidad' => '2.5', 'solicitud' => (string) Str::uuid()];
        $this->post('/panel/acopio/reciclajes', $datos)->assertSessionHasErrors('entrega');
        $this->put('/panel/acopio/materiales', ['materiales' => [$pet->id, $pieza->id], 'centro_id' => $ajeno->id])->assertRedirect();
        $this->assertDatabaseCount('centro_materiales', 3);
        $this->post('/panel/acopio/reciclajes', $datos)->assertSessionHasErrors('cantidad');

        $porPieza = array_replace($datos, ['cantidad' => '2']);
        $this->post('/panel/acopio/reciclajes', $porPieza)->assertRedirect();
        $this->post('/panel/acopio/reciclajes', $porPieza)->assertRedirect();
        $pesada = array_replace($datos, ['material' => $pet->id, 'solicitud' => (string) Str::uuid(), 'centro_id' => $ajeno->id]);
        $this->post('/panel/acopio/reciclajes', $pesada)->assertRedirect();
        $this->assertDatabaseCount('reciclajes', 2);
        $this->assertSame(0, $ciudadano->movimientos()->count());
        $pet->update(['puntos_por_kg' => 500]);

        $otroRegistro = $ciudadano->reciclajes()->create(['material_id' => $pet->id, 'centro_id' => $ajeno->id,
            'registrado_por' => $actor->id, 'gramos' => 1000, 'tasa_por_kg' => 14]);
        $this->patch('/panel/acopio/reciclajes/'.$otroRegistro->id, ['estado' => 'Validado'])->assertNotFound();
        foreach (Reciclaje::query()->where('centro_id', $centro->id)->get() as $entrega) {
            $this->patch('/panel/acopio/reciclajes/'.$entrega->id, ['estado' => 'Validado'])->assertRedirect();
            $this->patch('/panel/acopio/reciclajes/'.$entrega->id, ['estado' => 'Validado'])->assertSessionHasErrors('entrega');
        }
        $this->assertSame(49, (int) $ciudadano->movimientos()->sum('puntos'));
        $this->get('/panel/acopio/reportes')->assertOk()->assertSee('2.500')->assertDontSee('Sede ajena');
        $this->get('/panel/acopio')->assertViewHas('indicadores', fn ($i) => $i['Piezas validadas'] === 2 && $i['Kilogramos validados'] === 2.5);
        $this->get('/centros-acopio/'.$ajeno->id)->assertOk()->assertSee('Equipo')->assertDontSee('PET');
        $this->put('/panel/acopio/materiales', ['materiales' => [$pet->id]])->assertRedirect();
        $this->assertDatabaseHas('centro_materiales', ['centro_id' => $centro->id, 'material_id' => $pieza->id, 'aceptado' => false]);
        $this->get('/centros-acopio/'.$centro->id)->assertOk()->assertDontSee('Equipo');
        $this->get('/panel/acopio/reciclajes')->assertOk()->assertDontSee('Equipo');
        $this->get('/panel/acopio/consultas-generales?tipo=aceptadas')->assertOk()->assertSee('Equipo');
        Http::assertNothingSent();
    }

    public function test_canje_registra_operador_y_beneficiario_sin_duplicar_cargos(): void
    {
        $centro = $this->centro('Sede propia');
        $otroCentro = $this->centro('Otra sede');
        $actor = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $otroActor = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $otroCentro->id]);
        $ciudadano = User::factory()->create();
        $otro = User::factory()->create();
        $material = $this->material('PET', 14);
        $beneficio = Beneficio::query()->create(['nombre' => 'Taller local', 'descripcion' => 'Una plaza', 'puntos' => 25, 'stock' => 1]);
        $entrega = $ciudadano->reciclajes()->create(['centro_id' => $centro->id, 'material_id' => $material->id,
            'registrado_por' => $actor->id, 'gramos' => 2000, 'tasa_por_kg' => 14]);
        $this->actingAs($actor)->patch('/panel/acopio/reciclajes/'.$entrega->id, ['estado' => 'Validado'])->assertRedirect();
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->actingAs($admin);
        $datos = ['beneficio' => $beneficio->id, 'ciudadano' => $ciudadano->public_id, 'solicitud' => (string) Str::uuid(), 'centro_id' => $otroCentro->id];
        $this->post('/panel/administrador/canjes', array_replace($datos, ['ciudadano' => $otro->public_id]))->assertSessionHasErrors('canje');
        $this->assertSame(1, $beneficio->fresh()->stock);
        $this->post('/panel/administrador/canjes', $datos)->assertRedirect('/panel/administrador/canjes');
        $this->post('/panel/administrador/canjes', $datos)->assertRedirect();
        $this->assertDatabaseCount('canjes', 1);
        $this->assertDatabaseHas('canjes', ['centro_id' => null, 'operador_id' => $admin->id, 'usuario_id' => $ciudadano->id, 'puntos' => 25]);
        $this->assertSame(3, (int) $ciudadano->movimientos()->sum('puntos'));
        $this->assertSame(0, $beneficio->fresh()->stock);
        $this->get('/panel/administrador/canjes')->assertOk()->assertSee('Taller local');
        $this->post('/panel/administrador/canjes', array_replace($datos, ['ciudadano' => $otro->public_id]))->assertConflict();
        $this->actingAs($otroActor)->get('/panel/acopio/canjes?centro_id='.$centro->id)->assertNotFound();
        $this->get('/panel/acopio/movimientos')->assertNotFound();
        $this->post('/panel/administrador/canjes', $datos)->assertForbidden();
    }

    public function test_admin_consulta_con_filtros_graficas_y_paginacion_y_solo_crea_personal(): void
    {
        $centro = $this->centro('Sede principal');
        $material = $this->material('PET', 14);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $ciudadano = User::factory()->create();
        $entrega = $ciudadano->reciclajes()->create(['centro_id' => $centro->id, 'material_id' => $material->id,
            'registrado_por' => $acopio->id, 'gramos' => 2000, 'tasa_por_kg' => 14, 'estado' => 'Validado', 'puntos' => 28]);
        $ciudadano->movimientos()->create(['reciclaje_id' => $entrega->id, 'puntos' => 28]);
        User::factory()->count(12)->create();
        $this->actingAs(User::factory()->create(['rol' => 'ADMINISTRADOR']));
        $this->get('/panel/administrador')->assertOk()
            ->assertViewHas('indicadores', fn ($i) => $i['Ciudadanos registrados'] === 13 && $i['EcoPuntos acreditados'] === 28)
            ->assertViewHas('graficas', fn ($g) => $g['Reciclajes por centro'] === ['Sede principal' => 1]
                && array_sum($g['EcoPuntos otorgados por mes']) === 28 && $g['Estados de entregas'] === ['Validado' => 1]);
        $this->get('/panel/administrador/usuarios?page=2')->assertOk()->assertViewHas('filas', fn ($f) => $f->currentPage() === 2);
        foreach (['centros', 'materiales', 'movimientos', 'canjes', 'reportes'] as $seccion) {
            $this->get('/panel/administrador/'.$seccion)->assertOk();
        }
        $url = '/panel/administrador/consultas?centro_id='.$centro->id.'&material_id='.$material->id.'&estado=Validado';
        $this->get($url.'&desde='.now('America/Mexico_City')->toDateString())->assertOk()->assertSee('#'.$entrega->id);
        $this->get($url.'&hasta=2000-01-01')->assertOk()->assertSee('No encontramos coincidencias');
        $clave = fake()->password(18);
        $this->post('/panel/administrador/usuarios', ['name' => 'Auxiliar', 'email' => 'auxiliar@example.test', 'rol' => 'ADMINISTRADOR',
            'centro_id' => $centro->id, 'password' => $clave, 'password_confirmation' => $clave])->assertRedirect('/panel/administrador/usuarios');
        $auxiliar = User::query()->where('email', 'auxiliar@example.test')->firstOrFail();
        $this->assertSame('ACOPIO', $auxiliar->rol->value);
        $this->assertFalse(Hash::check($clave, $auxiliar->password));
        Mail::assertSent(CorreoEcoSuma::class, fn ($correo) => $correo->hasTo($auxiliar->email)
            && $correo->accion === 'Establecer mi contraseña');
    }

    private function centro(string $nombre): CentroAcopio
    {
        return CentroAcopio::query()->create(['nombre' => $nombre, 'direccion' => 'Dirección ficticia', 'latitud' => 20, 'longitud' => -98]);
    }

    private function material(string $nombre, int $tasaKg, string $unidad = 'kg', ?int $tasaPieza = null): Material
    {
        return Material::query()->create(['nombre' => $nombre, 'categoria' => 'Pruebas', 'puntos_por_kg' => $tasaKg,
            'unidad' => $unidad, 'puntos_por_pieza' => $tasaPieza]);
    }
}
