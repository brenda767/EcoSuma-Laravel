<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class Fase10KTest extends TestCase
{
    use RefreshDatabase;

    public function test_alta_separa_encargado_de_cuenta_y_acopio_solo_edita_su_centro(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $otro = CentroAcopio::create(['nombre' => 'Centro ajeno', 'direccion' => 'Otra vía']);
        $datos = ['nombre' => 'Centro nuevo', 'direccion' => 'Calle principal', 'colonia' => 'Centro',
            'horario' => '8 a 15', 'telefono' => '5550000100', 'coordenadas' => '20, -98'];
        $this->actingAs($admin)->post('/gestion/centros', $datos + [
            'responsable' => 'Encargado inicial', 'nombre_cuenta' => 'Cuenta del operador', 'email' => 'acopio@example.test',
        ])->assertRedirect('/panel/administrador/centros');
        $centro = CentroAcopio::where('nombre', $datos['nombre'])->sole();
        $acopio = User::where('email', 'acopio@example.test')->sole();
        $this->assertSame('Encargado inicial', $centro->responsable);
        $this->assertSame('Cuenta del operador', $acopio->name);
        $acopio->forceFill(['password_pending' => false])->save();
        $this->actingAs($acopio)->post('/gestion/mi-centro', $datos + ['responsable' => 'Encargado actualizado', 'centro_id' => $otro->id])->assertRedirect();
        $this->assertSame('Encargado actualizado', $centro->fresh()->responsable);
        $this->assertSame('Cuenta del operador', $acopio->fresh()->name);
        $this->assertNull($otro->fresh()->responsable);
        $this->post('/gestion/centros/'.$otro->id.'/responsable', ['responsable' => 'Nombre ajeno'])->assertForbidden();
        $this->get('/panel/acopio/centros')->assertOk()->assertSee('Encargado actualizado');
    }

    public function test_catalogo_refleja_asociaciones_activas_y_cambios_de_acopio(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Centro habilitado', 'direccion' => 'Calle A']);
        $inactivo = CentroAcopio::create(['nombre' => 'Centro inactivo', 'direccion' => 'Calle B', 'activo' => false]);
        $deshabilitado = CentroAcopio::create(['nombre' => 'Asociación deshabilitada', 'direccion' => 'Calle C']);
        $material = Material::create(['nombre' => 'Papel de prueba', 'categoria' => 'Papel', 'puntos_por_kg' => 3]);
        $centro->materiales()->attach($material->id, ['aceptado' => true]);
        $inactivo->materiales()->attach($material->id, ['aceptado' => true]);
        $deshabilitado->materiales()->attach($material->id, ['aceptado' => false]);
        $this->get('/materiales')->assertOk()->assertSee('Centros que lo reciben')
            ->assertSee(route('centros.show', $centro->id))->assertDontSee($inactivo->nombre)->assertDontSee($deshabilitado->nombre);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $this->actingAs($acopio)->put('/panel/acopio/materiales', ['materiales' => []])->assertRedirect();
        $this->get('/materiales')->assertOk()->assertSee('Actualmente no hay centros que reciban este material')
            ->assertDontSee($centro->nombre);
    }

    public function test_tablero_retirado_conserva_reportes_y_preferencia_de_letra_compartida(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $centro = CentroAcopio::create(['nombre' => 'Filtro de centro', 'direccion' => 'Calle de prueba']);
        $this->actingAs($admin)->get('/panel/administrador?periodo=personalizado&desde=2026-01-01&hasta=2026-01-10&centro_id='.$centro->id)
            ->assertOk()->assertSee('Cantidad reciclada por mes · Kilogramos')->assertSee('Cantidad reciclada por mes · Piezas')
            ->assertDontSee('Participación ciudadana por colonia')->assertDontSee('Beneficios más canjeados')->assertDontSee('Materiales recibidos · entregas validadas');
        $this->get('/panel/administrador/reportes-y-consultas?tipo=participacion')->assertOk();
        $this->post('/mi-perfil/apariencia', ['tema' => 'oscuro', 'letra' => 'grande'])->assertRedirect();
        $this->get('/mi-perfil/accesibilidad')->assertOk()->assertSee('data-letra="grande"', false);
        $this->post('/mi-perfil/accesibilidad', ['letra' => 'pequena', 'contraste' => 'alto', 'movimiento' => 'reducido'])->assertRedirect();
        $this->assertSame('oscuro', $admin->fresh()->preferencias['tema']);
        $this->get('/mi-perfil/apariencia')->assertOk()->assertSee('data-letra="pequena"', false);
    }
}
