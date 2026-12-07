<?php

namespace Tests\Feature;

use App\Models\CentroAcopio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Fase11Test extends TestCase
{
    use RefreshDatabase;

    public function test_catalogo_publico_tiene_metadatos_propios_y_omite_el_paquete_privado(): void
    {
        $centro = CentroAcopio::create(['nombre' => 'Centro "de prueba"', 'direccion' => 'Calle de prueba']);
        $paginas = [
            '/' => 'Descubre cómo reciclar con EcoSuma',
            '/materiales' => 'Consulta materiales reciclables',
            '/centros-acopio' => 'Encuentra centros de acopio de EcoSuma',
            '/centros-acopio/'.$centro->id => 'centro de acopio Centro &quot;de prueba&quot;',
            '/actividades/talleres' => 'Consulta fechas, horarios y lugares',
            '/actividades/campanas' => 'Descubre las campañas de reciclaje vigentes',
        ];
        foreach ($paginas as $ruta => $descripcion) {
            $this->get($ruta)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeaderMissing('X-Robots-Tag')->assertSee('name="description"', false)
                ->assertSee($descripcion, false)->assertDontSee('privado-', false);
        }
    }

    public function test_acceso_y_panel_privado_signalizan_no_indexar(): void
    {
        $this->get('/iniciar-sesion')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Saltar al contenido');
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->actingAs($admin)->get('/panel/administrador')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private')->assertDontSee('name="description"', false);
    }
}
