<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class InterfacesKtorTest extends TestCase
{
    private const BASE = 'https://ktor.example.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.ktor.url' => self::BASE, 'services.ktor.operacion' => true]);
        Http::preventStrayRequests();
    }

    public function test_tablero_admin_usa_marco_indicadores_y_graficas_originales(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => $this->cuenta('ADMINISTRADOR'),
            self::BASE.'/api/web/admin/estadisticas/dashboard' => Http::response([
                'reciclaje' => [['total' => 8, 'pendientes' => 2, 'validadas' => 5, 'rechazadas' => 1, 'kg' => 11.5, 'piezas' => 8]],
                'series' => ['RECICLAJE' => [['periodoInicio' => '2026-12-01', 'indicador' => 'KILOGRAMOS_VALIDADOS', 'unidad' => 'KG', 'valor' => 11.5]]],
            ]),
            self::BASE.'/api/web/admin/centros-acopio' => Http::response([]),
        ]);

        $this->entrar();
        $this->get('/operacion')->assertOk()->assertSee('Panel de administración')
            ->assertSee('eco-dashboard-graficas', false)->assertSee('eco-indicadores-grupo', false)
            ->assertSee('data-chart-value="11.5"', false)->assertSee('Menú de administración')
            ->assertDontSee('eco-publico', false);
    }

    public function test_acopio_usa_nombres_ktor_y_la_revision_original_de_entregas(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => $this->cuenta('ACOPIO'),
            self::BASE.'/api/web/acopio/estadisticas/dashboard' => Http::response(['reciclaje' => [], 'series' => (object) []]),
            self::BASE.'/api/web/acopio/entregas?*' => Http::response([
                ['id' => 17, 'idCiudadano' => 51, 'idCentro' => 2, 'idMaterial' => 3, 'cantidad' => 1.25,
                    'puntosObtenidos' => 0, 'estado' => 'PENDIENTE', 'fechaRegistro' => '2026-12-07T20:05:00Z', 'unidadMedidaRegistro' => 'kg'],
                ['id' => 18, 'idCiudadano' => 51, 'idCentro' => 2, 'idMaterial' => 3, 'cantidad' => 2,
                    'puntosObtenidos' => 4, 'estado' => 'VALIDADO', 'fechaRegistro' => '2026-12-07T20:10:00Z', 'unidadMedidaRegistro' => 'kg'],
            ]),
            self::BASE.'/api/web/acopio/mi-centro/materiales' => Http::response([
                ['idMaterial' => 3, 'nombre' => 'PET de prueba', 'activo' => true, 'materialActivo' => true],
            ]),
            self::BASE.'/api/web/acopio/centros-acopio' => Http::response([['id' => 2, 'nombre' => 'Centro de prueba']]),
            self::BASE.'/api/materiales' => Http::response([['id' => 3, 'nombre' => 'PET de prueba']]),
            self::BASE.'/api/web/acopio/ciudadanos?id=51' => Http::response([['id' => 51, 'nombre' => 'Ciudadana', 'apellido' => 'de prueba']]),
            self::BASE.'/api/web/acopio/ciudadanos?id=51&limite=12' => Http::response([['id' => 51, 'nombre' => 'Ciudadana', 'apellido' => 'de prueba']]),
        ]);

        $this->entrar();
        $this->get('/operacion')->assertOk()->assertSee('Panel de acopio')->assertSee('Menú de acopio')
            ->assertSee('eco-dashboard-graficas', false)->assertDontSee('eco-publico', false);
        $this->get('/operacion/entregas')->assertOk()->assertSee('Registrar entrega')
            ->assertSee('eco-revisar-entrega', false)->assertSee('Ciudadana de prueba')->assertSee('Centro de prueba')
            ->assertSee('PET de prueba')->assertSee('07/12/2026 14:05')->assertSee('Aceptar entrega')->assertSee('Rechazar entrega');
        $this->getJson('/operacion/buscar/ciudadanos?id=51')->assertOk()
            ->assertExactJson([['id' => 51, 'name' => 'Ciudadana de prueba']]);
        $this->get('/operacion/formularios/centros')->assertForbidden();
        Http::assertSent(fn (Request $req) => str_ends_with($req->url(), '/ciudadanos?id=51')
            && $req->hasHeader('Authorization', 'Bearer encabezado.contenido.firma'));
    }

    public function test_registro_de_centro_conserva_formulario_mapa_y_coordenadas_ktor(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => $this->cuenta('ADMINISTRADOR'),
            self::BASE.'/api/centros-acopio' => Http::response([]),
            self::BASE.'/api/web/admin/centros-acopio' => Http::response(['id' => 90], 201),
        ]);
        $this->entrar();
        $this->get('/operacion/formularios/centros')->assertOk()->assertSee('Registrar centro de acopio')
            ->assertSee('eco-formulario-grid', false)->assertSee('data-eco-mapa="selector"', false);
        $this->post('/operacion/centros', ['nombre' => 'Centro de prueba', 'direccion' => 'Dirección de prueba', 'coordenadas' => '19.42, -99.12'])
            ->assertRedirect(route('ktor.panel', 'centros'))->assertSessionHas('mensaje', 'Centro registrado.');

        Http::assertSent(fn (Request $req) => $req->method() === 'POST' && $req->url() === self::BASE.'/api/web/admin/centros-acopio'
            && $req->data() === ['nombre' => 'Centro de prueba', 'direccion' => 'Dirección de prueba',
                'latitud' => 19.42, 'longitud' => -99.12, 'horario' => '', 'telefono' => '']);
    }

    public function test_reporte_de_centros_consulta_los_materiales_aceptados_del_centro_elegido(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => $this->cuenta('ADMINISTRADOR'),
            self::BASE.'/api/web/admin/centros-acopio' => Http::response([['id' => 2, 'nombre' => 'Centro de prueba']]),
            self::BASE.'/api/web/admin/estadisticas/materiales-centro?idCentro=2' => Http::response([
                ['idCentro' => 2, 'idMaterial' => 3, 'material' => 'PET de prueba', 'unidadCatalogo' => 'kg'],
            ]),
        ]);

        $this->entrar();
        $url = '/operacion/reportes-y-consultas?tipo=centros';
        $this->get($url)->assertOk()->assertSee('Consultar materiales')->assertDontSee('PET de prueba');
        $this->get($url.'&idCentro=2')->assertOk()->assertSee('Centro de prueba')->assertSee('PET de prueba');
        Http::assertSentCount(4);
    }

    public function test_admin_crea_material_en_ktor_desde_el_formulario_original(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => $this->cuenta('ADMINISTRADOR'),
            self::BASE.'/api/web/admin/materiales' => Http::response(['id' => 90], 201),
        ]);

        $this->entrar();
        $this->get('/operacion/formularios/materiales')->assertOk()->assertSee('Crear nuevo material')
            ->assertSee('eco-formulario-grid', false)->assertSee('EcoPuntos por unidad');
        $this->post('/operacion/materiales/catalogo', [
            'nombre' => 'Material de prueba', 'descripcion' => 'Descripción de prueba',
            'unidadMedida' => 'kg', 'puntosPorUnidad' => '2.25',
        ])->assertRedirect(route('ktor.panel', 'materiales'))->assertSessionHas('mensaje', 'Material registrado.');

        Http::assertSent(fn (Request $req) => $req->method() === 'POST' && $req->url() === self::BASE.'/api/web/admin/materiales'
            && $req->data()['puntosPorUnidad'] === 2.25 && $req->data()['unidadMedida'] === 'kg');
    }

    public function test_preferencias_originales_quedan_en_el_navegador_de_la_cuenta_ktor(): void
    {
        Http::fake([self::BASE.'/api/auth/web/login' => $this->cuenta('ACOPIO')]);
        $this->entrar();
        $this->get('/operacion/configuracion/apariencia')->assertOk()->assertSee('Tamaño de letra')->assertSee('Vista previa');
        $respuesta = $this->post('/operacion/configuracion/apariencia', ['tema' => 'oscuro', 'letra' => 'grande'])
            ->assertRedirect(route('ktor.configuracion.editar', 'apariencia'))->assertCookie('ecosuma_preferencias_web21');
        $this->withCookie('ecosuma_preferencias_web21', $respuesta->getCookie('ecosuma_preferencias_web21')->getValue())
            ->get('/operacion/personalizacion/eco-personaje')->assertOk()->assertSee('Mi EcoPersonaje')
            ->assertSee('data-tema="oscuro"', false)->assertSee('data-letra="grande"', false)
            ->assertSee('name="animal"', false);
        Http::assertSentCount(1);
    }

    private function entrar(): void
    {
        $this->post('/iniciar-sesion', ['email' => 'personal@example.test', 'password' => 'ClaveDePrueba9'])
            ->assertRedirect(route('ktor.panel'));
    }

    private function cuenta(string $rol)
    {
        return Http::response(['success' => true, 'token' => 'encabezado.contenido.firma',
            'user' => ['id' => 21, 'role' => $rol, 'fullName' => 'Personal de prueba', 'email' => 'personal@example.test']]);
    }
}
