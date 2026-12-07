<?php

namespace Tests\Integration;

use App\Models\Beneficio;
use App\Models\Canje;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Reciclaje;
use App\Models\User;
use App\Services\OperacionesEcoSuma;
use App\Services\ResumenEcoSuma;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\MySqlEcoSuma;
use Tests\TestCase;

class OperacionesConcurrentesMySqlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        MySqlEcoSuma::conectar();
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
    }

    public function test_registro_y_validacion_concurrentes_generan_una_entrega_y_un_abono(): void
    {
        [$acopio, $ciudadano, $material] = $this->escenario();
        $clave = (string) Str::uuid();
        $argumentos = ['registrar', $acopio->id, $material->id, $clave, $ciudadano->email];
        $this->assertSame(['aplicada', 'aplicada'], $this->competir('users', $acopio->id, $argumentos, $argumentos));
        $this->assertSame(1, $ciudadano->reciclajes()->count());
        $entrega = $ciudadano->reciclajes()->firstOrFail();

        $argumentos = ['validar', $acopio->id, $entrega->id, '-'];
        $this->assertSame(['aplicada', 'rechazada'], $this->competir('reciclajes', $entrega->id, $argumentos, $argumentos));
        $this->assertSame(28, $entrega->fresh()->puntos);
        $this->assertSame(1, $ciudadano->movimientos()->count());
    }

    public function test_dos_canjes_del_mismo_usuario_no_sobregiran_el_saldo(): void
    {
        [$acopio, $ciudadano, $material, $beneficio] = $this->escenario(2);
        $this->acreditar($acopio, $ciudadano, $material);
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $auxiliar = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->assertSame(['aplicada', 'rechazada'], $this->competir('users', $ciudadano->id,
            ['canjear', $admin->id, $beneficio->id, (string) Str::uuid(), $ciudadano->email],
            ['canjear', $auxiliar->id, $beneficio->id, (string) Str::uuid(), $ciudadano->email]));
        $this->assertSame(3, (int) $ciudadano->movimientos()->sum('puntos'));
        $this->assertSame(1, $ciudadano->canjes()->count());
        $this->assertSame(1, $beneficio->fresh()->stock);
    }


    public function test_folios_publicos_distintos_para_canjes_concurrentes(): void
    {
        [$acopio, $persona, $material, $beneficio] = $this->escenario(2);
        $otra = User::factory()->create();
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $auxiliar = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->acreditar($acopio, $persona, $material);
        $this->acreditar($acopio, $otra, $material);
        $this->assertSame(['aplicada', 'aplicada'], $this->competir('beneficios', $beneficio->id,
            ['canjear', $admin->id, $beneficio->id, (string) Str::uuid(), $persona->email],
            ['canjear', $auxiliar->id, $beneficio->id, (string) Str::uuid(), $otra->email]));
        $canjes = Canje::where('beneficio_id', $beneficio->id)->get();
        $this->assertCount(2, $canjes->pluck('folio_publico')->unique());
        $this->assertCount(2, $canjes->pluck('folio')->unique());
    }

    public function test_dos_usuarios_compiten_por_la_ultima_unidad(): void
    {
        [$acopio, $persona, $material, $beneficio] = $this->escenario();
        $otra = User::factory()->create();
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $auxiliar = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $this->acreditar($acopio, $persona, $material);
        $this->acreditar($acopio, $otra, $material);
        $this->assertSame(['aplicada', 'rechazada'], $this->competir('beneficios', $beneficio->id,
            ['canjear', $admin->id, $beneficio->id, (string) Str::uuid(), $persona->email],
            ['canjear', $auxiliar->id, $beneficio->id, (string) Str::uuid(), $otra->email]));
        $this->assertSame(0, $beneficio->fresh()->stock);
        $this->assertSame(1, $persona->canjes()->count() + $otra->canjes()->count());
        $this->assertSame(31, (int) ($persona->movimientos()->sum('puntos') + $otra->movimientos()->sum('puntos')));
    }

    public function test_reintento_de_canje_no_duplica_el_debito_aunque_se_agote_el_stock(): void
    {
        [$acopio, $ciudadano, $material, $beneficio] = $this->escenario();
        $this->acreditar($acopio, $ciudadano, $material);
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $argumentos = ['canjear', $admin->id, $beneficio->id, (string) Str::uuid(), $ciudadano->email];
        $this->assertSame(['aplicada', 'aplicada'], $this->competir('users', $admin->id, $argumentos, $argumentos));
        $this->assertSame(1, $ciudadano->canjes()->count());
        $this->assertSame(2, $ciudadano->movimientos()->count());
        $this->assertSame(3, (int) $ciudadano->movimientos()->sum('puntos'));
        $this->assertSame(0, $beneficio->fresh()->stock);
        $this->assertDatabaseHas('canjes', ['operador_id' => $admin->id, 'centro_id' => null, 'usuario_id' => $ciudadano->id]);
    }

    public function test_graficas_e_indicadores_corresponden_a_mysql_y_se_filtran_por_centro(): void
    {
        [$acopio, $ciudadano, $material, $beneficio] = $this->escenario();
        $this->acreditar($acopio, $ciudadano, $material);
        $centro = $acopio->centro;
        $pieza = Material::query()->create([
            'nombre' => 'Equipo '.Str::uuid(), 'categoria' => 'Prueba', 'unidad' => 'pieza',
            'puntos_por_kg' => 0, 'puntos_por_pieza' => 5,
        ]);
        $centro->materiales()->attach($pieza->id);
        $operaciones = app(OperacionesEcoSuma::class);
        $operaciones->registrar($acopio, $ciudadano->email, $pieza->id, 3000, (string) Str::uuid());
        $operaciones->resolver($acopio, $ciudadano->reciclajes()->latest('id')->firstOrFail()->id, 'Validado');
        $admin = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $operaciones->canjear($admin, $ciudadano->email, $beneficio->id, (string) Str::uuid());

        $resumen = app(ResumenEcoSuma::class)->obtener($centro->id);
        $this->assertSame(2, $resumen['indicadores']['Entregas registradas']);
        $this->assertEquals(2, $resumen['indicadores']['Kilogramos validados']);
        $this->assertSame(3, $resumen['indicadores']['Piezas validadas']);
        $this->assertSame(0, $resumen['indicadores']['EcoPuntos canjeados']);
        $this->assertSame(43, array_sum($resumen['graficas']['EcoPuntos otorgados por mes']));
        $this->assertSame([$material->nombre => 1, $pieza->nombre => 1], $resumen['graficas']['Materiales recibidos · entregas validadas']);
        $this->assertSame(['Validado' => 2], $resumen['graficas']['Estados de entregas']);

        $filtrado = app(ResumenEcoSuma::class)->obtener(null, [
            'periodo' => 'personalizado', 'desde' => today()->subDay()->toDateString(),
            'hasta' => today()->addDay()->toDateString(), 'centro_id' => (string) $centro->id,
        ]);
        $this->assertSame(2, $filtrado['indicadores']['Entregas registradas']);
        $this->assertSame(1, array_sum($filtrado['graficas']['Participación ciudadana por colonia']));

        $global = app(ResumenEcoSuma::class)->obtener(null);
        $this->assertSame(DB::table('users')->where('rol', 'CIUDADANO')->count(), $global['indicadores']['Ciudadanos registrados']);
        $this->assertSame((int) DB::table('movimientos_ecopuntos')->where('puntos', '>', 0)->sum('puntos'), $global['indicadores']['EcoPuntos acreditados']);
        $periodo = [now()->startOfMonth()->subMonths(5), now()->startOfMonth()->addMonth()->subSecond()];
        $this->assertSame(DB::table('users')->where('rol', 'CIUDADANO')->whereBetween('created_at', $periodo)->count(), array_sum($global['graficas']['Ciudadanos registrados por mes']));
        $this->assertSame((int) DB::table('movimientos_ecopuntos')->where('puntos', '>', 0)->whereBetween('created_at', $periodo)->sum('puntos'),
            array_sum($global['graficas']['EcoPuntos otorgados por mes']));
        $this->assertSame(DB::table('reciclajes')->count(), array_sum($global['graficas']['Estados de entregas']));
        $this->assertNotEmpty($global['graficas']['Reciclajes por centro']);
    }

    public function test_innodb_impide_un_abono_repetido_y_una_referencia_inexistente(): void
    {
        [$acopio, $ciudadano, $material] = $this->escenario();
        $entrega = $this->acreditar($acopio, $ciudadano, $material);
        $this->assertSame('InnoDB', DB::selectOne("SHOW TABLE STATUS WHERE Name = 'movimientos_ecopuntos'")->Engine);
        $this->comprobarRestriccion(1062, fn () => $ciudadano->movimientos()->create(['puntos' => 28, 'reciclaje_id' => $entrega->id]));
        $this->comprobarRestriccion(1452, fn () => $ciudadano->movimientos()->create(['puntos' => 28, 'reciclaje_id' => PHP_INT_MAX]));
        $this->assertSame(28, (int) $ciudadano->movimientos()->sum('puntos'));
    }

    public function test_mismo_token_de_contrasena_solo_se_consume(): void
    {
        $personal = User::factory()->create(['rol' => 'ADMINISTRADOR']);
        $token = \Illuminate\Support\Facades\Password::createToken($personal);
        $procesos = [];
        foreach (['Clave-concurrente-A', 'Clave-concurrente-B'] as $clave) {
            $datos = ['email' => $personal->email, 'token' => $token, 'password' => $clave, 'password_confirmation' => $clave];
            $proceso = new Process([PHP_BINARY, base_path('tests/Support/restablecer-mysql.php')],
                base_path(), ['APP_ENV' => 'testing'], input: json_encode($datos, JSON_THROW_ON_ERROR), timeout: 90);
            $proceso->start();
            $procesos[] = $proceso;
        }
        $resultados = [];
        foreach ($procesos as $proceso) {
            $this->assertSame(0, $proceso->wait(), $proceso->getErrorOutput());
            $resultados[] = $proceso->getOutput();
        }
        $this->assertEqualsCanonicalizing(['aplicada', 'rechazada'], $resultados);
        $this->assertFalse(\Illuminate\Support\Facades\Password::tokenExists($personal, $token));
    }

    public function test_mysql_persiste_encargado_sin_renombrar_la_cuenta_de_acopio(): void
    {
        [$operador] = $this->escenario();
        $centro = $operador->centro;
        $this->actingAs($operador)->post('/gestion/mi-centro', [
            'nombre' => $centro->nombre, 'direccion' => 'Sede de prueba MySQL', 'colonia' => 'Centro',
            'horario' => '8 a 15', 'telefono' => '5550000200', 'coordenadas' => '20, -98',
            'responsable' => 'Encargado de prueba MySQL',
        ])->assertRedirect('/panel/acopio/centros');

        $this->assertSame('Encargado de prueba MySQL', $centro->fresh()->responsable);
        $this->assertSame($operador->name, $operador->fresh()->name);
    }

    private function escenario(int $stock = 1): array
    {
        $sufijo = (string) Str::uuid();
        $centro = CentroAcopio::query()->create(['nombre' => 'Centro '.$sufijo, 'direccion' => 'Dirección ficticia']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $ciudadano = User::factory()->create();
        $material = Material::query()->create(['nombre' => 'PET '.$sufijo, 'categoria' => 'Prueba', 'puntos_por_kg' => 14]);
        $centro->materiales()->attach($material->id);
        $beneficio = Beneficio::query()->create(['nombre' => 'Taller '.$sufijo, 'descripcion' => 'Prueba', 'puntos' => 25, 'stock' => $stock]);

        return [$acopio, $ciudadano, $material, $beneficio];
    }

    public function test_mysql_asigna_codigos_distintos_en_altas_concurrentes(): void
    {
        [$actor] = $this->escenario();
        $correos = [Str::uuid().'@example.test', Str::uuid().'@example.test'];
        $procesos = array_map(fn ($correo) => new Process([
            PHP_BINARY, base_path('tests/Support/operacion-mysql.php'), 'ciudadano', (string) $actor->id, '-', '-', $correo,
        ], base_path(), ['APP_ENV' => 'testing'], timeout: 30), $correos);
        foreach ($procesos as $proceso) {
            $proceso->start();
        }
        foreach ($procesos as $proceso) {
            $this->assertSame(0, $proceso->wait(), $proceso->getErrorOutput());
        }
        $codigos = User::query()->whereIn('email', $correos)->pluck('codigo_ciudadano', 'email');
        $this->assertCount(2, $codigos->unique());
        foreach ($codigos as $codigo) {
            $this->assertMatchesRegularExpression('/^ECO-[0-9]{6,}$/', $codigo);
        }
        $this->comprobarRestriccion(1062, fn () => DB::table('users')->where('email', $correos[0])
            ->update(['codigo_ciudadano' => $codigos[$correos[1]]]));
    }

    public function test_centros_concurrentes_obtienen_codigos_publicos_distintos(): void
    {
        [$actor] = $this->escenario();
        $nombres = ['Norte '.Str::uuid(), 'Sur '.Str::uuid()];
        $procesos = array_map(fn ($nombre) => new Process([
            PHP_BINARY, base_path('tests/Support/operacion-mysql.php'), 'centro', (string) $actor->id, '-', '-', $nombre,
        ], base_path(), ['APP_ENV' => 'testing'], timeout: 30), $nombres);
        foreach ($procesos as $proceso) {
            $proceso->start();
        }
        foreach ($procesos as $proceso) {
            $this->assertSame(0, $proceso->wait(), $proceso->getErrorOutput());
        }
        $centros = CentroAcopio::query()->whereIn('nombre', $nombres)->get();
        $this->assertCount(2, $centros->pluck('codigo_publico')->unique());
        foreach ($centros as $centro) {
            $this->assertMatchesRegularExpression('/^CA-[0-9]{3,}$/', $centro->codigo_publico);
        }
    }

    private function acreditar(User $acopio, User $ciudadano, Material $material): Reciclaje
    {
        $servicio = app(OperacionesEcoSuma::class);
        $servicio->registrar($acopio, $ciudadano->email, $material->id, 2000, (string) Str::uuid());
        $entrega = $ciudadano->reciclajes()->latest('id')->firstOrFail();
        $servicio->resolver($acopio, $entrega->id, 'Validado');

        return $entrega;
    }

    private function competir(string $tabla, int $fila, array ...$operaciones): array
    {
        $procesos = [];
        try {
            DB::beginTransaction();
            DB::table($tabla)->where('id', $fila)->lockForUpdate()->first();
            foreach ($operaciones as $operacion) {
                $proceso = new Process([PHP_BINARY, base_path('tests/Support/operacion-mysql.php'), ...array_map('strval', $operacion)],
                    base_path(), ['APP_ENV' => 'testing'], timeout: 30);
                $proceso->start();
                $procesos[] = $proceso;
            }
            $limite = microtime(true) + 12;
            do {
                $esperas = collect(DB::select('SHOW FULL PROCESSLIST'))->filter(fn ($fila) =>
                    $fila->db === 'ecosuma_laravel_test' && is_string($fila->Info)
                    && str_contains(strtolower($fila->Info), 'for update') && str_contains($fila->Info, $tabla))->count();
                if ($esperas >= count($procesos)) {
                    break;
                }
                usleep(50000);
            } while (microtime(true) < $limite);

            $this->assertGreaterThanOrEqual(count($procesos), $esperas, 'Las dos conexiones deben estar esperando el mismo bloqueo.');
            DB::commit();
            $resultados = [];
            foreach ($procesos as $proceso) {
                $this->assertSame(0, $proceso->wait(), $proceso->getErrorOutput());
                $resultados[] = trim($proceso->getOutput());
            }
            sort($resultados);

            return $resultados;
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            foreach ($procesos as $proceso) {
                if ($proceso->isRunning()) {
                    $proceso->stop();
                }
            }
        }
    }

    private function comprobarRestriccion(int $codigo, callable $operacion): void
    {
        try {
            $operacion();
            $this->fail('MySQL aceptó un movimiento inválido.');
        } catch (QueryException $error) {
            $this->assertSame($codigo, $error->errorInfo[1]);
        }
    }
}
