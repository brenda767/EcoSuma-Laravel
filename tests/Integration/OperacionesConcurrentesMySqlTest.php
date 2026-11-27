<?php

namespace Tests\Integration;

use App\Models\Beneficio;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Reciclaje;
use App\Models\User;
use App\Services\OperacionesEcoSuma;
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
        $this->assertSame(['aplicada', 'rechazada'], $this->competir('users', $ciudadano->id,
            ['canjear', $ciudadano->id, $beneficio->id, (string) Str::uuid()],
            ['canjear', $ciudadano->id, $beneficio->id, (string) Str::uuid()]));
        $this->assertSame(3, (int) $ciudadano->movimientos()->sum('puntos'));
        $this->assertSame(1, $ciudadano->canjes()->count());
        $this->assertSame(1, $beneficio->fresh()->stock);
    }

    public function test_dos_usuarios_compiten_por_la_ultima_unidad(): void
    {
        [$acopio, $persona, $material, $beneficio] = $this->escenario();
        $otra = User::factory()->create();
        $this->acreditar($acopio, $persona, $material);
        $this->acreditar($acopio, $otra, $material);
        $this->assertSame(['aplicada', 'rechazada'], $this->competir('beneficios', $beneficio->id,
            ['canjear', $persona->id, $beneficio->id, (string) Str::uuid()],
            ['canjear', $otra->id, $beneficio->id, (string) Str::uuid()]));
        $this->assertSame(0, $beneficio->fresh()->stock);
        $this->assertSame(1, $persona->canjes()->count() + $otra->canjes()->count());
        $this->assertSame(31, (int) ($persona->movimientos()->sum('puntos') + $otra->movimientos()->sum('puntos')));
    }

    public function test_reintento_de_canje_no_duplica_el_debito_aunque_se_agote_el_stock(): void
    {
        [$acopio, $ciudadano, $material, $beneficio] = $this->escenario();
        $this->acreditar($acopio, $ciudadano, $material);
        $argumentos = ['canjear', $ciudadano->id, $beneficio->id, (string) Str::uuid()];
        $this->assertSame(['aplicada', 'aplicada'], $this->competir('users', $ciudadano->id, $argumentos, $argumentos));
        $this->assertSame(1, $ciudadano->canjes()->count());
        $this->assertSame(2, $ciudadano->movimientos()->count());
        $this->assertSame(3, (int) $ciudadano->movimientos()->sum('puntos'));
        $this->assertSame(0, $beneficio->fresh()->stock);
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

    private function escenario(int $stock = 1): array
    {
        $sufijo = (string) Str::uuid();
        $centro = CentroAcopio::query()->create(['nombre' => 'Centro '.$sufijo, 'direccion' => 'Dirección ficticia']);
        $acopio = User::factory()->create(['rol' => 'ACOPIO', 'centro_id' => $centro->id]);
        $ciudadano = User::factory()->create();
        $material = Material::query()->create(['nombre' => 'PET '.$sufijo, 'categoria' => 'Prueba', 'puntos_por_kg' => 14]);
        $beneficio = Beneficio::query()->create(['nombre' => 'Taller '.$sufijo, 'descripcion' => 'Prueba', 'puntos' => 25, 'stock' => $stock]);

        return [$acopio, $ciudadano, $material, $beneficio];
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
