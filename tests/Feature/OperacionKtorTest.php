<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class OperacionKtorTest extends TestCase
{
    private const BASE = 'https://ktor.example.test';
    private const JWT = 'encabezado.contenido.firma';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.ktor.url' => self::BASE, 'services.ktor.operacion' => true]);
        Http::preventStrayRequests();
    }

    public function test_administrador_accede_con_jwt_y_no_puede_mutar_entregas_de_acopio(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => Http::response($this->autenticado('ADMINISTRADOR')),
            self::BASE.'/api/web/admin/estadisticas/dashboard' => Http::response(['reciclaje' => [['total' => 1, 'pendientes' => 0, 'validadas' => 1, 'rechazadas' => 0, 'kg' => 1.25, 'piezas' => 0]], 'series' => (object) []]),
            self::BASE.'/api/web/admin/centros-acopio*' => Http::response([]),
            self::BASE.'/api/web/admin/entregas*' => Http::response([[
                'id' => 99, 'idCiudadano' => 51, 'idCentro' => 2, 'idMaterial' => 3,
                'cantidad' => 1.25, 'puntosObtenidos' => 5, 'estado' => 'VALIDADO', 'fechaRegistro' => '2026-12-07T08:00:00Z',
            ]]),
        ]);

        $this->iniciar()->assertRedirect(route('ktor.panel'))
            ->assertSessionHas('ecosuma.ktor.web', fn ($value) => is_string($value) && ! str_contains($value, self::JWT));
        $this->get('/operacion')->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Entregas confirmadas')->assertDontSee(self::JWT);
        $this->post('/operacion/entregas', ['idCiudadano' => 51])->assertForbidden();
        $this->get('/panel/administrador')->assertRedirect(route('login'));

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $peticion) => $peticion->url() === self::BASE.'/api/auth/web/login'
            && $peticion->method() === 'POST' && $peticion['password'] === 'ClaveLocal9'
            && ! $peticion->hasHeader('Authorization'));
        Http::assertSent(fn (Request $peticion) => str_starts_with($peticion->url(), self::BASE.'/api/web/admin/estadisticas/dashboard')
            && $peticion->hasHeader('Authorization', 'Bearer '.self::JWT));
    }

    public function test_acopio_registra_y_resuelve_entregas_con_contratos_exactos(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => Http::response($this->autenticado('ACOPIO')),
            self::BASE.'/api/web/acopio/ciudadanos?id=51&limite=25' => Http::response([['id' => 51, 'nombre' => 'Ciudadano', 'apellido' => 'de prueba']]),
            self::BASE.'/api/web/acopio/entregas' => Http::response(['id' => 17, 'estado' => 'PENDIENTE'], 201),
            self::BASE.'/api/web/acopio/entregas/17/confirmar' => Http::response(['id' => 17, 'estado' => 'VALIDADO']),
            self::BASE.'/api/web/acopio/entregas/18/rechazar' => Http::response(['id' => 18, 'estado' => 'RECHAZADO']),
        ]);

        $this->iniciar()->assertRedirect(route('ktor.panel'));
        $this->get('/operacion/canjes')->assertForbidden();
        $this->get('/operacion/ciudadanos?id=51')->assertOk()->assertSee('Ciudadano')->assertSee('51');
        $this->post('/operacion/entregas', ['idCiudadano' => 51, 'idMaterial' => 3, 'cantidad' => '1.250'])
            ->assertRedirect(route('ktor.panel', 'entregas'))->assertSessionHas('mensaje', 'Entrega registrada.');
        $this->put('/operacion/entregas/17/confirmar')->assertSessionHas('mensaje', 'Entrega confirmada.');
        $this->put('/operacion/entregas/18/rechazar', ['motivo' => 'Material incorrecto'])
            ->assertSessionHas('mensaje', 'Entrega rechazada.');

        Http::assertSentCount(5);
        Http::assertSent(fn (Request $peticion) => $peticion->url() === self::BASE.'/api/web/acopio/entregas'
            && $peticion->method() === 'POST' && $peticion->body() === '{"idCiudadano":51,"idMaterial":3,"cantidad":1.250}'
            && $peticion->hasHeader('Authorization', 'Bearer '.self::JWT));
        Http::assertSent(fn (Request $peticion) => str_ends_with($peticion->url(), '/18/rechazar')
            && $peticion->method() === 'PUT' && $peticion['motivo'] === 'Material incorrecto');
    }

    public function test_rechaza_rol_ciudadano_y_expira_jwt_401_sin_caer_en_mysql(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => Http::sequence()
                ->push($this->autenticado('CIUDADANO'))
                ->push($this->autenticado('ACOPIO')),
            self::BASE.'/api/web/acopio/estadisticas/dashboard' => Http::response([], 401),
            self::BASE.'/api/web/acopio/entregas*' => Http::response([], 401),
        ]);

        $this->iniciar()->assertSessionHasErrors('email')->assertSessionMissing('ecosuma.ktor.web');
        $this->get('/operacion')->assertRedirect(route('login'));
        $this->iniciar()->assertRedirect(route('ktor.panel'));
        $this->get('/operacion')->assertRedirect(route('login'))->assertSessionMissing('ecosuma.ktor.web');
        Http::assertSentCount(3);
    }

    public function test_admin_crea_beneficio_y_consulta_canje_por_titular_ktor(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => Http::response($this->autenticado('ADMINISTRADOR')),
            self::BASE.'/api/web/admin/beneficios' => Http::response(['id' => 8, 'nombre' => 'Beneficio de prueba'], 201),
            self::BASE.'/api/web/admin/canjes/saldo*' => Http::response(['disponibles' => 12.75]),
            self::BASE.'/api/web/admin/canjes/99/cancelar' => Http::response(['id' => 99, 'estado' => 'CANCELADO']),
            self::BASE.'/api/web/admin/canjes?*' => Http::response([
                ['id' => 99, 'usuarioId' => 51, 'beneficio' => 'Beneficio de prueba', 'estado' => 'PENDIENTE'],
            ]),
        ]);

        $this->iniciar();
        $this->get('/operacion/canjes')->assertOk()->assertSee('data-busqueda-titular', false)->assertSee('name="idUsuario"', false);
        $this->post('/operacion/beneficios', ['nombre' => 'Beneficio de prueba', 'puntosRequeridos' => '2.50', 'stockInicial' => 3])
            ->assertSessionHas('mensaje', 'Beneficio creado.');
        $this->get('/operacion/canjes?idUsuario=51')->assertOk()->assertSee('Beneficio de prueba')->assertSee('12.75');
        $this->put('/operacion/canjes/99/cancelar', ['idUsuario' => 51, 'motivo' => 'Solicitud del ciudadano'])
            ->assertRedirect(route('ktor.panel', ['seccion' => 'canjes', 'idUsuario' => 51]));
        Http::assertSentCount(5);
        Http::assertSent(fn (Request $peticion) => $peticion->url() === self::BASE.'/api/web/admin/beneficios'
            && str_contains($peticion->body(), '"puntosRequeridos":2.50') && $peticion->hasHeader('Authorization', 'Bearer '.self::JWT));
    }

    public function test_programas_conservan_idempotencia_y_publican_con_revision_del_servidor(): void
    {
        $borrador = ['datos' => ['idTaller' => 40, 'titulo' => 'Taller de prueba'], 'estado' => 'BORRADOR', 'revision' => 7];
        Http::fake([
            self::BASE.'/api/auth/web/login' => Http::response($this->autenticado('ADMINISTRADOR')),
            self::BASE.'/api/web/admin/talleres' => fn (Request $peticion) => $peticion->method() === 'GET'
                ? Http::response([$borrador]) : Http::response(['programa' => $borrador, 'aplicado' => false], 200),
            self::BASE.'/api/web/admin/talleres/40/publicar' => Http::response([], 409),
        ]);
        $clave = '79d38a90-fbad-482c-bde7-13c3e2aefe7f';

        $this->iniciar();
        $this->post('/operacion/programas/talleres', [
            'titulo' => 'Taller de prueba', 'descripcion' => 'Descripción de prueba', 'modalidad' => 'PRESENCIAL',
            'urlInscripcion' => 'https://forms.gle/registro', 'fechaInicio' => '2027-01-08T10:00', 'claveIdempotencia' => $clave,
        ])->assertSessionHas('mensaje', 'Borrador guardado.');
        $this->get('/operacion/talleres')->assertOk()->assertSee('Taller de prueba')->assertSee('value="7"', false);
        $this->put('/operacion/programas/talleres/40/publicar', ['revisionEsperada' => 7])
            ->assertSessionHas('errorOperacion')->assertSessionMissing('mensaje');
        Http::assertSentCount(4);
        Http::assertSent(fn (Request $peticion) => $peticion->method() === 'POST'
            && $peticion->url() === self::BASE.'/api/web/admin/talleres'
            && $peticion['claveIdempotencia'] === $clave
            && $peticion['datos']['fechaInicio'] === '2027-01-08T10:00:00-06:00'
            && $peticion['datos']['urlInscripcion'] === 'https://forms.gle/registro');
        Http::assertSent(fn (Request $peticion) => str_ends_with($peticion->url(), '/40/publicar')
            && $peticion['revisionEsperada'] === 7);
    }

    public function test_reporte_pdf_usa_estadisticas_ktor_por_colonia_y_los_mismos_filtros(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => Http::response($this->autenticado('ADMINISTRADOR')),
            self::BASE.'/api/web/admin/estadisticas/reciclaje*' => Http::response([[
                'etiquetaColonia' => 'Colonia de prueba', 'total' => 3, 'pendientes' => 1, 'validadas' => 2,
                'rechazadas' => 0, 'participantes' => 2, 'kg' => 5.75, 'piezas' => 8,
            ]]),
        ]);

        $this->iniciar();
        $periodo = '?fechaInicio=2026-12-01&fechaFin=2026-12-07';
        $this->get('/operacion/reciclaje'.$periodo)->assertOk()->assertSee('Colonia de prueba')->assertSee('5.75');
        $pdf = $this->get('/operacion/reciclaje/pdf'.$periodo)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $solicitudes = Http::recorded(fn (Request $request) => str_contains($request->url(), '/estadisticas/reciclaje'))->values();
        $this->assertCount(2, $solicitudes);
        $this->assertSame($solicitudes[0][0]->url(), $solicitudes[1][0]->url());
        parse_str(parse_url($solicitudes[0][0]->url(), PHP_URL_QUERY), $filtros);
        $this->assertSame(['fechaInicio' => '2026-12-01', 'fechaFin' => '2026-12-07', 'dimension' => 'COLONIA'], $filtros);
    }

    public function test_acopio_solo_edita_centro_propio_y_cambia_vinculo_de_material(): void
    {
        Http::fake([
            self::BASE.'/api/auth/web/login' => Http::response($this->autenticado('ACOPIO')),
            self::BASE.'/api/web/acopio/mi-centro' => Http::response([
                'id' => 4, 'nombre' => 'Centro de prueba', 'direccion' => 'Calle de prueba',
            ]),
            self::BASE.'/api/web/acopio/mi-centro/materiales/7' => Http::response(null, 204),
        ]);

        $this->iniciar();
        $this->get('/operacion/mi-centro')->assertOk()->assertSee('Centro de prueba');
        $this->put('/operacion/mi-centro', ['nombre' => 'Centro editado', 'direccion' => 'Calle de prueba', 'idCentro' => 99])
            ->assertSessionHas('mensaje', 'Centro actualizado.');
        $this->put('/operacion/materiales/7', ['activo' => '0'])->assertSessionHas('mensaje', 'Material actualizado.');
        $this->post('/operacion/centros', ['nombre' => 'Otro centro'])->assertForbidden();
        Http::assertSentCount(4);
        Http::assertSent(fn (Request $peticion) => $peticion->method() === 'PUT'
            && $peticion->url() === self::BASE.'/api/web/acopio/mi-centro'
            && $peticion['nombre'] === 'Centro editado' && ! array_key_exists('idCentro', $peticion->data()));
        Http::assertSent(fn (Request $peticion) => $peticion->method() === 'PUT'
            && str_ends_with($peticion->url(), '/materiales/7') && $peticion['activo'] === false);
    }

    public function test_admin_publica_campana_usando_el_id_y_revision_ktor(): void
    {
        $borrador = ['datos' => ['idCampana' => 38, 'titulo' => 'Campaña de prueba'], 'estado' => 'BORRADOR', 'revision' => 3];
        Http::fake([
            self::BASE.'/api/auth/web/login' => Http::response($this->autenticado('ADMINISTRADOR')),
            self::BASE.'/api/web/admin/campanas' => fn (Request $peticion) => $peticion->method() === 'GET'
                ? Http::response([$borrador]) : Http::response(['programa' => $borrador, 'aplicado' => true], 201),
            self::BASE.'/api/web/admin/campanas/38/publicar' => Http::response([
                'programa' => array_replace($borrador, ['estado' => 'PUBLICADA', 'revision' => 4]), 'aplicado' => true,
            ]),
        ]);

        $this->iniciar();
        $this->post('/operacion/programas/campanas', [
            'titulo' => 'Campaña de prueba', 'descripcion' => 'Jornada de prueba', 'objetivoAmbiental' => 'Reciclaje',
            'fechaInicio' => '2027-01-08T10:00', 'fechaFin' => '2027-01-08T12:00',
            'claveIdempotencia' => '79d38a90-fbad-482c-bde7-13c3e2aefe7f',
        ])->assertSessionHas('mensaje', 'Borrador guardado.');
        $this->get('/operacion/campanas')->assertOk()->assertSee('Campaña de prueba')->assertSee('value="3"', false);
        $this->put('/operacion/programas/campanas/38/publicar', ['revisionEsperada' => 3])
            ->assertSessionHas('mensaje', 'Programa publicado.');

        Http::assertSentCount(4);
        Http::assertSent(fn (Request $peticion) => $peticion->method() === 'PUT'
            && $peticion->url() === self::BASE.'/api/web/admin/campanas/38/publicar'
            && $peticion['revisionEsperada'] === 3);
    }

    public function test_actividades_anonimas_remiten_a_movil_en_modo_ktor(): void
    {
        Http::fake();
        $this->get('/actividades/talleres')->assertOk()->assertSee('aplicación móvil de EcoSuma');
        Http::assertNothingSent();
    }

    public function test_modo_operativo_desactivado_no_realiza_solicitudes(): void
    {
        config(['services.ktor.operacion' => false]);
        Http::fake();

        $this->get('/operacion')->assertNotFound();
        Http::assertNothingSent();
    }

    private function iniciar()
    {
        return $this->from('/iniciar-sesion')->post('/iniciar-sesion', [
            'email' => 'prueba@example.test', 'password' => 'ClaveLocal9',
        ]);
    }

    private function autenticado(string $rol): array
    {
        return ['success' => true, 'message' => 'Bienvenido', 'token' => self::JWT,
            'user' => ['id' => 4, 'role' => $rol, 'fullName' => 'Personal de prueba']];
    }
}
