<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Taller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class Fase8GTest extends TestCase
{
    use RefreshDatabase;

    public function test_codigos_de_centro_y_alta_de_personal_conservan_el_modulo(): void
    {
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR']);
        $centro = CentroAcopio::create(['nombre'=>'Centro Norte', 'direccion'=>'Calle Uno']);
        $otro = CentroAcopio::create(['nombre'=>'Centro Sur', 'direccion'=>'Calle Dos']);
        $this->assertSame('CA-001', $centro->codigo_publico);
        $this->assertNotSame($centro->codigo_publico, $otro->codigo_publico);
        $this->actingAs($admin)->get('/gestion/centros/personal/nuevo')->assertRedirect('/gestion/centros/nuevo');
        $this->get('/gestion/centros/nuevo')->assertOk()->assertSee('Volver a centros de acopio')
            ->assertSee('aria-current="page"', false)->assertDontSee('name="centro_id"', false);
        $this->post('/gestion/centros/personal', [
            'name'=>'Operador Norte', 'email'=>'norte@example.test', 'centro_id'=>$centro->id,
            'password'=>'Clave temporal fuerte 37!', 'password_confirmation'=>'Clave temporal fuerte 37!',
        ])->assertRedirect('/panel/administrador/centros');
        $this->assertSame($centro->id, User::where('email', 'norte@example.test')->sole()->centro->id);
        $this->get('/panel/administrador/centros?codigo_centro=CA-001')->assertOk()->assertSee($centro->nombre)->assertViewHas('filas', fn ($filas) => $filas->total() === 1 && $filas->first()->is($centro));
    }

    public function test_acopio_propone_material_y_solo_admin_habilita_su_puntaje(): void
    {
        $centro = CentroAcopio::create(['nombre'=>'Centro Norte','direccion'=>'Calle Uno']);
        $acopio = User::factory()->create(['rol'=>'ACOPIO','centro_id'=>$centro->id]);
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR']);
        $persona = User::factory()->create(['rol'=>'CIUDADANO']);
        $datos = ['nombre'=>'Corcho Prénsado','categoria'=>'Otros','descripcion'=>'Corcho limpio','unidad'=>'kg','puntos_por_kg'=>100];
        $this->actingAs($admin)->post('/gestion/materiales',$datos)->assertForbidden();
        $this->actingAs($acopio)->post('/gestion/materiales',$datos)->assertRedirect('/panel/acopio/materiales');
        $material = Material::sole();
        $this->assertNull($material->tasa());
        $this->assertTrue($centro->materiales()->whereKey($material)->exists());
        $this->assertSame(1, $admin->unreadNotifications()->count());
        $this->post('/gestion/materiales', array_replace($datos, ['nombre'=>'CORCHO PRENSADO']))->assertSessionHasErrors('nombre');
        $this->post('/gestion/materiales/'.$material->id.'/tasa',['tasa'=>100])->assertForbidden();
        $entrega = ['correo'=>$persona->email,'material'=>$material->id,'cantidad'=>2,'solicitud'=>(string) Str::uuid()];
        $this->post('/panel/acopio/reciclajes',$entrega)->assertSessionHasErrors('entrega');
        $this->actingAs($admin)->post('/gestion/materiales/'.$material->id.'/tasa',['tasa'=>8])->assertRedirect('/panel/administrador/materiales');
        $this->actingAs($acopio)->post('/panel/acopio/reciclajes',$entrega)->assertRedirect('/panel/acopio/reciclajes');
        $this->assertDatabaseHas('reciclajes',['tasa_por_kg'=>8,'estado'=>'Pendiente']);
    }

    public function test_electronicos_exigen_permiso_explicito_por_centro(): void
    {
        $sede = CentroAcopio::create(['nombre'=>'Sede especializada','direccion'=>'Calle Norte']);
        $actor = User::factory()->create(['rol'=>'ACOPIO','centro_id'=>$sede->id]);
        $material = Material::create(['nombre'=>'Teclados','categoria'=>'Electrónicos','unidad'=>'pieza','puntos_por_kg'=>0,'puntos_por_pieza'=>2]);

        $this->actingAs($actor)->put('/panel/acopio/materiales', ['materiales'=>[$material->id]])->assertSessionHasErrors('materiales');
        $this->assertFalse($sede->materiales()->whereKey($material)->exists());
        $sede->materiales()->attach($material, ['aceptado'=>false,'manejo_autorizado'=>true]);
        $this->put('/panel/acopio/materiales', ['materiales'=>[$material->id]])->assertRedirect('/panel/acopio/materiales');
        $this->assertTrue($sede->materiales()->whereKey($material)->exists());
    }

    public function test_limita_accesorios_y_respalda_configuracion_anterior_al_guardar(): void
    {
        $anterior = ['animal'=>'rana','nombre'=>'Trébol','fondo'=>'huerto','color'=>'natural','accesorios'=>['gorra','casco','planta']];
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR','ecopersonaje'=>$anterior]);
        $this->actingAs($admin)->get('/mi-ecopersonaje')->assertOk()->assertSee('Ninguno');
        $this->assertSame($anterior, $admin->fresh()->ecopersonaje);
        $this->post('/mi-ecopersonaje', ['animal'=>'rana','accesorios'=>['gorra','casco']])->assertSessionHasErrors('accesorios');
        $this->post('/mi-ecopersonaje', array_replace($anterior, ['accesorios'=>['gorra','planta']]))->assertRedirect('/mi-ecopersonaje');
        $this->assertSame($anterior, $admin->fresh()->ecopersonaje['respaldo_anterior']);
        $this->assertSame(['gorra','planta'], $admin->fresh()->ecopersonaje['accesorios']);
    }

    public function test_galeria_lista_permitida_y_pagina_predeterminada(): void
    {
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR']);
        User::factory()->count(55)->create();
        $this->actingAs($admin)->get('/panel/administrador/usuarios')->assertOk()
            ->assertSee('Mostrando 1 a 50 de 56')->assertSee('Página 1 de 2')->assertSee('Siguiente');
        $this->get('/panel/administrador/usuarios?page=2')->assertOk()->assertSee('Anterior');
        $pdf = $this->get('/panel/administrador/usuarios/pdf?periodo=todos&por_pagina=25');
        $pdf->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertGreaterThan(2, preg_match_all('~/Type\s*/Page\b~', $pdf->getContent()));

        $datos = ['nombre'=>'Cuidado del jardín','descripcion'=>'Sesión de prueba','fecha'=>now()->addDay()->toDateString(),
            'horario'=>'10:30','ubicacion'=>'Aula Verde','cupo'=>8,'estado'=>'Borrador','imagen_galeria'=>'vegetal'];
        $this->post('/gestion/programas/talleres',$datos)->assertRedirect('/panel/administrador/talleres');
        $taller = Taller::sole();
        $this->assertSame('galeria:vegetal',$taller->imagen);
        $this->get('/programas/talleres/'.$taller->id.'/imagen')->assertRedirect('/ilustraciones/vegetal.svg');
        $this->post('/gestion/programas/talleres',array_replace($datos,['imagen_galeria'=>'../config']))
            ->assertSessionHasErrors('imagen_galeria');
    }
}
