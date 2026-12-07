<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\EcoSumaFase8ESinteticoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

final class Fase8ETest extends TestCase
{
    use RefreshDatabase;

    public function test_consulta_combina_apellidos_codigo_correo_y_colonia(): void
    {
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR']);
        $maria = User::factory()->create(['name'=>'María López Pérez','email'=>'maria-8e@example.test','colonia'=>'Centro']);
        User::factory()->create(['name'=>'María López Silva','email'=>'otra-8e@example.test','colonia'=>'Jardines']);
        $base = '/panel/administrador/reportes-y-consultas?tipo=usuarios';
        $filtros = '&'.http_build_query(['nombre_ciudadano'=>' LÓPEZ  Pérez ','codigo'=>strtolower($maria->codigo_ciudadano),
            'correo_busqueda'=>'MARIA-8E','colonia'=>'Centro','hasta'=>$maria->created_at->toDateString()]);
        $this->actingAs($admin)->get($base.$filtros)->assertOk()->assertSee('1 resultados encontrados')->assertDontSee($maria->name)->assertDontSee('María López Silva');
        $this->get($base.'&codigo=ECO-999999')->assertOk()->assertSee('No encontramos coincidencias');
        $this->get($base.'&desde=2026-12-01&hasta=2026-01-01')->assertSessionHasErrors('hasta');
        $this->get('/panel/administrador/reportes-y-consultas/pdf?tipo=usuarios'.$filtros)->assertOk()->assertHeader('Content-Type','application/pdf');
    }

    public function test_preferencias_privadas_y_contrasena_se_validan_en_servidor(): void
    {
        $admin = User::factory()->create(['rol'=>'ADMINISTRADOR','password'=>'Actual-Segura-8e']);
        $otro = User::factory()->create(['rol'=>'ADMINISTRADOR']);
        $this->actingAs($admin)->post('/mi-perfil/apariencia',['tema'=>'oscuro','letra'=>'extra','acento'=>'lavanda','lateral'=>'contraido'])
            ->assertRedirect('/mi-perfil/apariencia');
        $this->get('/panel/administrador')->assertOk()->assertSee('data-tema="oscuro"',false)->assertSee('data-formato="pastel"',false);
        $this->actingAs($otro)->get('/panel/administrador')->assertDontSee('data-tema="oscuro"',false);
        $this->actingAs($admin)->post('/mi-perfil/seguridad',['current_password'=>'Clave-incorrecta','password'=>'Nueva-Clave-8e-2026','password_confirmation'=>'Nueva-Clave-8e-2026'])
            ->assertSessionHasErrors('current_password')->assertSessionMissing('_old_input.current_password');
        $this->post('/mi-perfil/seguridad',['current_password'=>'Actual-Segura-8e','password'=>'Nueva-Clave-8e-2026','password_confirmation'=>'Nueva-Clave-8e-2026'])
            ->assertRedirect('/mi-perfil/seguridad');
        $this->assertTrue(Hash::check('Nueva-Clave-8e-2026',$admin->fresh()->password));
        $this->post('/mi-perfil/cuenta',['name'=>'Nombre autorizado','email'=>$admin->email,'rol'=>'ACOPIO','centro_id'=>9])->assertRedirect();
        $this->assertSame('ADMINISTRADOR',$admin->fresh()->rol->value);
        $this->assertNull($admin->fresh()->centro_id);
        $this->post('/mi-perfil/apariencia',['restablecer'=>'1'])->assertRedirect();
        $this->assertNull($admin->fresh()->preferencias);
    }

    public function test_seeder_rechaza_entornos_ajenos_a_desarrollo_local(): void
    {
        $this->expectException(RuntimeException::class);
        $this->seed(EcoSumaFase8ESinteticoSeeder::class);
    }
}
