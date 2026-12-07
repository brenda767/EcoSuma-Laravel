<?php

namespace Database\Seeders;

use App\Auth\RolEcoSuma;
use App\Models\Beneficio;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\User;
use App\Services\BaseLocalEcoSuma;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class EcoSumaDemoSeeder extends Seeder
{
    public function run(): void
    {
        app(BaseLocalEcoSuma::class)->verificar();

        $archivo = storage_path('app/private/ecosuma-demo-access.txt');
        if (file_exists($archivo) || User::query()->whereIn('email', ['ciudadano@example.test', 'acopio@example.test', 'admin@example.test'])->exists()) {
            throw new RuntimeException('La demostración ya tiene cuentas o un archivo de acceso. No se reemplazaron.');
        }

        $accesos = [];
        $archivoNuevo = false;
        try {
            DB::transaction(function () use ($archivo, &$archivoNuevo, &$accesos): void {
                $centro = CentroAcopio::query()->firstOrCreate(['nombre' => 'Aula Verde · Demostración'], [
                    'direccion' => 'Dirección ficticia para la demostración', 'horario' => 'Lunes a viernes, 09:00–15:00',
                    'latitud' => 20.0833, 'longitud' => -98.3667,
                ]);
                foreach (['Papel' => 8, 'PET' => 14, 'Aluminio' => 20] as $nombre => $tasa) {
                    $material = Material::query()->firstOrCreate(['nombre' => $nombre], ['categoria' => 'Demostración', 'puntos_por_kg' => $tasa]);
                    $centro->materiales()->syncWithoutDetaching([$material->id]);
                }
                Beneficio::query()->firstOrCreate(['nombre' => 'Taller de huerto · Demostración'], [
                    'descripcion' => 'Cupo ficticio para practicar el canje.', 'puntos' => 25, 'stock' => 10,
                ]);

                foreach (['ciudadano' => RolEcoSuma::Ciudadano, 'acopio' => RolEcoSuma::Acopio, 'admin' => RolEcoSuma::Administrador] as $prefijo => $rol) {
                    $correo = $prefijo.'@example.test';
                    $clave = Str::password(24);
                    $persona = new User(['name' => $rol->value.' · Demostración', 'email' => $correo, 'password' => $clave]);
                    $persona->forceFill(['rol' => $rol, 'centro_id' => $rol === RolEcoSuma::Acopio ? $centro->id : null])->save();
                    if ($rol !== RolEcoSuma::Ciudadano) {
                        $accesos[] = $correo.' | '.$clave;
                    }
                }

                $handle = @fopen($archivo, 'xb');
                if (! $handle) {
                    throw new RuntimeException('No se pudo crear el archivo privado de acceso.');
                }
                $archivoNuevo = true;
                $contenido = implode(PHP_EOL, $accesos).PHP_EOL;
                $escrito = fwrite($handle, $contenido);
                fclose($handle);
                if ($escrito !== strlen($contenido)) {
                    throw new RuntimeException('No se pudo guardar el archivo privado completo.');
                }
            });
        } catch (\Throwable $error) {
            if ($archivoNuevo) {
                unlink($archivo);
            }
            throw $error;
        }

        $this->command?->info('Accesos generados en storage/app/private/ecosuma-demo-access.txt.');
    }
}
