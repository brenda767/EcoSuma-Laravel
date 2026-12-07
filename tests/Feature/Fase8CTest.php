<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Reciclaje;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class Fase8CTest extends TestCase
{
    use RefreshDatabase;

    public function test_busqueda_por_nombre_distingue_homonimos_y_protege_datos(): void
    {
        $primera = User::factory()->create(['name' => 'Ana Verde', 'colonia' => 'Jardines']);
        $segunda = User::factory()->create(['name' => 'Ana Verde', 'colonia' => 'Bosques']);
        $centro = CentroAcopio::create(['nombre' => 'EcoCentro', 'direccion' => 'Sede de prueba']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $this->assertNotSame($primera->codigo_ciudadano, $segunda->codigo_ciudadano);
        $this->assertMatchesRegularExpression('/^ECO-[0-9]{6,}$/', $primera->codigo_ciudadano);
        $this->actingAs($acopio)->getJson('/gestion/ciudadanos/buscar?nombre=Ana')->assertOk()
            ->assertJsonCount(2)->assertJsonPath('0.codigo_ciudadano', $primera->codigo_ciudadano)
            ->assertJsonPath('1.colonia', 'Bosques')->assertJsonMissingPath('0.email');
        $this->actingAs($primera)->getJson('/gestion/ciudadanos/buscar?nombre=Ana')->assertForbidden();
    }

    public function test_entrega_multiple_estados_avisos_y_reintento_atomico(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Centro Eco', 'direccion' => 'Calle de prueba']);
        $otro = CentroAcopio::create(['nombre' => 'Centro Ajeno', 'direccion' => 'Otra calle']);
        $papel = Material::create(['nombre' => 'Papel', 'categoria' => 'Fibra', 'puntos_por_kg' => 8]);
        $envase = Material::create(['nombre' => 'Envase', 'categoria' => 'Envases', 'unidad' => 'pieza', 'puntos_por_kg' => 0, 'puntos_por_pieza' => 6]);
        $centro->materiales()->attach([$papel->id, $envase->id], ['aceptado' => true]);
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $ajeno = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $otro->id]);
        $persona = User::factory()->create(['colonia' => 'Bosques']);
        $datos = ['ciudadano_id' => $persona->id, 'solicitud' => (string) Str::uuid(), 'estado' => 'Validado',
            'lineas' => [['material' => $papel->id, 'cantidad' => '1.5'], ['material' => $envase->id, 'cantidad' => '2']]];
        $this->actingAs($admin)->post('/panel/acopio/reciclajes', $datos)->assertForbidden();
        $this->actingAs($acopio)->post('/panel/acopio/reciclajes', $datos)->assertRedirect();
        $this->post('/panel/acopio/reciclajes', $datos)->assertRedirect();
        $this->assertDatabaseCount('entregas_lote', 1);
        $this->assertDatabaseCount('reciclajes', 2);
        $this->assertSame(24, (int) $persona->movimientos()->sum('puntos'));
        $this->assertSame(4, $admin->unreadNotifications()->count());
        $primeraEntrega = Reciclaje::query()->firstOrFail();
        $this->patch('/panel/acopio/reciclajes/'.$primeraEntrega->id, ['estado' => 'Validado'])->assertSessionHasErrors('entrega');
        $this->assertSame(24, (int) $persona->movimientos()->sum('puntos'));
        $invalida = array_replace($datos, ['solicitud' => (string) Str::uuid()]);
        $invalida['lineas'][1]['cantidad'] = '1.5';
        $this->post('/panel/acopio/reciclajes', $invalida)->assertSessionHasErrors('cantidad');
        $this->assertDatabaseCount('reciclajes', 2);
        $this->assertSame(4, $admin->unreadNotifications()->count());
        $this->post('/panel/acopio/reciclajes', array_replace($datos, ['estado' => 'Pendiente', 'solicitud' => (string) Str::uuid()]))->assertRedirect();
        $pendiente = Reciclaje::query()->where('estado', 'Pendiente')->firstOrFail();
        $this->actingAs($ajeno)->patch('/panel/acopio/reciclajes/'.$pendiente->id, ['estado' => 'Validado'])->assertNotFound();
        $this->getJson('/notificaciones/recientes')->assertOk()->assertJsonPath('total', 0);
        $this->actingAs($acopio)->getJson('/notificaciones/recientes')->assertOk()->assertJsonPath('total', 2);
        $this->post('/notificaciones/leer/'.$admin->notifications()->firstOrFail()->id)->assertNotFound();
        $aviso = $acopio->unreadNotifications()->firstOrFail();
        $this->get('/notificaciones')->assertOk();
        $this->post('/notificaciones/leer/'.$aviso->id)->assertStatus(303)
            ->assertRedirect('/notificaciones/'.$aviso->id);
        $this->get('/notificaciones/'.$aviso->id)->assertOk();
        $this->assertNotNull($aviso->fresh()->read_at);
        $this->getJson('/notificaciones/recientes')->assertJsonPath('total', 1);
        $this->post('/panel/acopio/reciclajes', array_replace($datos, ['estado' => 'Rechazado', 'motivo' => 'Mezcla contaminada',
            'solicitud' => (string) Str::uuid()]))->assertRedirect();
        $this->assertDatabaseHas('reciclajes', ['estado' => 'Rechazado', 'motivo_rechazo' => 'Mezcla contaminada', 'puntos' => 0]);
        $this->assertSame(24, (int) $persona->movimientos()->sum('puntos'));
        $this->get('/panel/acopio/consultas-generales?tipo=historial')->assertOk()->assertSee('Entrega rechazada');
        $this->actingAs($ajeno)->get('/panel/acopio/consultas-generales?tipo=historial')->assertOk()->assertDontSee('Entrega rechazada');
        $this->actingAs($admin)->get('/panel/administrador/reportes?colonia=Bosques')->assertOk()->assertSee('Bosques')
            ->assertSee('Kilogramos validados')->assertSee('Piezas validadas');
        $this->get('/panel/administrador/reportes-y-consultas/pdf?tipo=reciclados&colonia=Bosques')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}
