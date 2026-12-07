<?php

namespace App\Console\Commands;

use App\Models\Material;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class AmpliarCatalogoEcoSuma extends Command
{
    protected $signature = 'ecosuma:ampliar-catalogo {--aplicar : Guarda los materiales faltantes}';

    protected $description = 'Incorpora materiales al catálogo local sin asignarlos a centros ni autorizar EcoPuntos';

    private const CATALOGO = [
        'Plásticos' => ['PET', 'HDPE', 'PVC', 'LDPE', 'Polipropileno', 'Tapitas de plástico', 'Bolsas de plástico', 'Envases de plástico'],
        'Papel y cartón' => ['Papel blanco', 'Papel periódico', 'Revistas', 'Cartón corrugado', 'Cartoncillo', 'Papel kraft'],
        'Metales' => ['Aluminio', 'Cobre', 'Hierro', 'Acero', 'Latas de aluminio', 'Latas de acero'],
        'Vidrio' => ['Vidrio transparente', 'Vidrio de color', 'Botellas de vidrio', 'Frascos de vidrio'],
        'Electrónicos' => ['Cables', 'Teclados', 'Cargadores', 'Componentes electrónicos'],
        'Textiles' => ['Ropa usada', 'Algodón', 'Retazos de tela'],
        'Orgánicos' => ['Hojas secas', 'Restos vegetales', 'Residuos adecuados para composta'],
        'Otros' => ['Envases multicapa', 'Corcho', 'Envases retornables'],
    ];

    public function handle(): int
    {
        $conexion = DB::connection();
        if (! app()->environment('local') || $conexion->getDriverName() !== 'mysql'
            || ! in_array($conexion->getConfig('host'), ['127.0.0.1', '::1', 'localhost'], true)
            || ! in_array($conexion->getDatabaseName(), ['ecosuma_laravel', 'ecosuma_pruebas'], true)) {
            $this->error('El comando requiere una base MySQL local y dedicada a EcoSuma.');

            return self::FAILURE;
        }

        $existentes = Material::query()->pluck('nombre')->map(Material::normalizarNombre(...))->flip();
        $filas = [];
        foreach (self::CATALOGO as $categoria => $materiales) {
            foreach ($materiales as $nombre) {
                $clave = Material::normalizarNombre($nombre);
                if (! $existentes->has($clave)) {
                    $filas[] = [
                        'nombre' => $nombre, 'nombre_normalizado' => $clave, 'categoria' => $categoria,
                        'unidad' => in_array($nombre, ['Teclados', 'Cargadores', 'Envases retornables'], true) ? 'pieza' : 'kg',
                        'puntos_por_kg' => 0, 'puntos_pendientes' => true, 'activo' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ];
                }
            }
        }

        $aplicar = $this->option('aplicar');
        $cantidad = $aplicar && $filas !== [] ? DB::table('materiales')->insertOrIgnore($filas) : count($filas);
        $this->line(($aplicar ? 'Materiales incorporados' : 'Materiales faltantes').': '.$cantidad);

        return self::SUCCESS;
    }
}
