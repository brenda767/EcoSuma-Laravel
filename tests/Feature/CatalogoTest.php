<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    private const BASE = 'https://ktor.example.test';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->app['env'] = 'production';
        config(['services.ktor.url' => self::BASE]);
        Http::preventStrayRequests();
    }

    public function test_lista_y_detalle_de_materiales(): void
    {
        $material = ['id' => 7, 'nombre' => 'Cartón', 'categoria' => 'Sin categoría', 'puntosPorKg' => 12];
        Http::fake([
            self::BASE.'/api/materiales' => Http::response([$material]),
            self::BASE.'/api/materiales/7' => Http::response($material),
            self::BASE.'/api/materiales/7/centros-acopio' => Http::response([[
                'id' => 3, 'nombre' => 'Centro Universitario', 'direccion' => 'Av. Universidad 10', 'horario' => '', 'telefono' => '',
            ]]),
        ]);

        $this->get('/materiales')->assertOk()->assertSee('Cartón')->assertSee('Tasa de EcoPuntos');
        $this->get('/materiales/7')->assertOk()->assertSee('Cartón')->assertSee('Disponible')->assertSee('Centro Universitario');
        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === self::BASE.'/api/materiales/7'
            && ! $request->hasHeader('Authorization'));
    }

    public function test_lista_y_detalle_de_centros_con_campos_opcionales(): void
    {
        $centro = ['id' => 3, 'nombre' => 'Centro Universitario', 'direccion' => 'Av. Universidad 10', 'horario' => '9:00 a 15:00', 'telefono' => ''];
        Http::fake([
            self::BASE.'/api/centros-acopio' => Http::response([$centro]),
            self::BASE.'/api/centros-acopio/3' => Http::response($centro),
            self::BASE.'/api/centros-acopio/3/materiales' => Http::response([[
                'idMaterial' => 7, 'nombre' => 'Cartón', 'puntosPorUnidad' => 12.5, 'activo' => true, 'materialActivo' => true,
            ]]),
        ]);

        $this->get('/centros-acopio')->assertOk()->assertSee('Centro Universitario');
        $this->get('/centros-acopio/3')->assertOk()->assertSee('9:00 a 15:00')
            ->assertSee('Sin información')->assertDontSee('Coordenadas')
            ->assertSee('Cartón')->assertDontSee('Recepción por kilogramo');
        Http::assertSentCount(3);
    }

    public function test_envia_coordenadas_y_muestra_la_distancia_devuelta(): void
    {
        Http::fake([self::BASE.'/api/centros-acopio/cercanos*' => Http::response([[
            'id' => 3, 'nombre' => 'Centro Universitario', 'direccion' => 'Av. Universidad 10',
            'latitud' => 19.44, 'longitud' => -99.12, 'horario' => '', 'telefono' => '', 'distanciaKm' => 1.25,
        ]])]);

        $this->get('/centros-acopio/cercanos?latitud=19.43&longitud=-99.13')
            ->assertOk()->assertSee('Centro Universitario')->assertSee('1.25 km');

        Http::assertSent(function (Request $request): bool {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return $query === ['latitud' => '19.43', 'longitud' => '-99.13'];
        });
    }

    public function test_rechaza_coordenadas_invalidas_sin_consultar_ktor(): void
    {
        Http::fake();

        $this->get('/centros-acopio/cercanos?latitud[]=19&longitud=181')
            ->assertUnprocessable()->assertSee('Ingresa una latitud')->assertSee('Ingresa una longitud');
        Http::assertNothingSent();
    }

    public function test_muestra_estados_vacios(): void
    {
        Http::fake([
            self::BASE.'/api/materiales' => Http::response([]),
            self::BASE.'/api/centros-acopio/cercanos*' => Http::response('', 204),
        ]);

        $this->get('/materiales')->assertOk()->assertSee('no hay materiales disponibles');
        $this->get('/centros-acopio/cercanos?latitud=0&longitud=0')
            ->assertOk()->assertSee('No se encontraron centros');
    }

    public function test_muestra_un_error_amigable_si_un_detalle_no_existe(): void
    {
        Http::fake([self::BASE.'/api/materiales/99' => Http::response(['error' => 'detalle interno'], 404)]);

        $this->get('/materiales/99')->assertNotFound()->assertSee('Elemento no encontrado')
            ->assertDontSee('detalle interno');
    }

    public function test_maneja_errores_http_y_respuestas_inesperadas(): void
    {
        Http::fake([
            self::BASE.'/api/materiales' => Http::response(['error' => 'detalle interno'], 500),
            self::BASE.'/api/centros-acopio' => Http::response('{}'),
            self::BASE.'/api/materiales/7' => Http::response(['id' => 7]),
        ]);

        $this->get('/materiales')->assertStatus(502)->assertDontSee('detalle interno');
        $this->get('/centros-acopio')->assertStatus(502)->assertSee('respuesta inesperada');
        $this->get('/materiales/7')->assertStatus(502)->assertSee('respuesta inesperada');
    }

    public function test_maneja_fallos_de_conexion(): void
    {
        Http::fake([self::BASE.'/api/materiales' => Http::failedConnection()]);

        $this->get('/materiales')->assertServiceUnavailable()->assertSee('no respondió a tiempo');
    }

    public function test_produccion_exige_https_sin_enviar_una_peticion(): void
    {
        config(['services.ktor.url' => 'http://ktor.example.test']);
        Http::fake();

        $this->get('/materiales')->assertServiceUnavailable();
        Http::assertNothingSent();
    }

    public function test_sin_url_muestra_un_estado_sin_hacer_una_peticion(): void
    {
        config(['services.ktor.url' => null]);
        Http::fake();

        $this->get('/materiales')->assertServiceUnavailable()->assertSee('se configure la conexión');
        Http::assertNothingSent();
    }
}
