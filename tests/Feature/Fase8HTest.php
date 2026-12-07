<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class Fase8HTest extends TestCase
{
    use RefreshDatabase;

    public function test_campana_y_listado_coinciden_por_usuario_sin_depender_de_paginacion(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $otro = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $crear = fn (User $cuenta) => $cuenta->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'prueba',
            'data' => ['tipo' => 'sistema.prueba', 'mensaje' => 'Aviso de prueba'],
        ]);
        foreach (range(1, 55) as $i) {
            $crear($admin);
        }
        $ajeno = $crear($otro);
        $aviso = $admin->unreadNotifications()->firstOrFail();

        $ruta = '/notificaciones?categoria=pendientes&por_pagina=25';
        $this->actingAs($admin)->get($ruta)->assertOk()
            ->assertSee('data-sin-leer>55', false)->assertSee('Mostrando 1 a 25 de 55');
        $this->getJson('/notificaciones/recientes')->assertJsonPath('total', 55);
        $this->post('/notificaciones/leer/'.$ajeno->id)->assertNotFound();
        $this->post('/notificaciones/leer/'.$aviso->id)->assertStatus(303);
        $lectura = $aviso->fresh()->read_at;
        $this->travel(1)->minutes();
        $this->post('/notificaciones/leer/'.$aviso->id)->assertStatus(303);
        $this->assertEquals($lectura, $aviso->fresh()->read_at);
        $this->assertNull($ajeno->fresh()->read_at);
        $this->get($ruta)->assertSee('data-sin-leer>54', false)->assertSee('Mostrando 1 a 25 de 54');
        $this->getJson('/notificaciones/recientes')->assertJsonPath('total', 54);
        $this->assertSame(55, $admin->notifications()->count());
    }
}
