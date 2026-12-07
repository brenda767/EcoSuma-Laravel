<?php

namespace Database\Seeders;

use App\Models\Beneficio;
use App\Models\Campana;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Reciclaje;
use App\Models\Taller;
use App\Models\User;
use App\Services\BaseLocalEcoSuma;
use App\Services\OperacionesEcoSuma;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EcoSumaFase8BDemoSeeder extends Seeder
{
    public function run(BaseLocalEcoSuma $base, OperacionesEcoSuma $operaciones): void
    {
        $base->verificar();
        $admin = User::query()->where('email', 'admin@example.test')->where('rol', 'ADMINISTRADOR')->where('activo', true)->firstOrFail();
        $acopio = User::query()->where('email', 'acopio@example.test')->where('rol', 'ACOPIO')->where('activo', true)->firstOrFail();

        DB::transaction(function () use ($operaciones, $admin, $acopio): void {
            $centro = CentroAcopio::firstOrCreate(['nombre' => 'Huerto Circular · Demostración'], [
                'direccion' => 'Dirección ficticia', 'colonia' => 'Senderos · Demo', 'horario' => 'Sábado, 09:00–13:00',
                'latitud' => 20.09, 'longitud' => -98.37,
            ]);
            $material = Material::firstOrCreate(['nombre' => 'Envases retornables · Demostración'], [
                'categoria' => 'Demostración', 'unidad' => 'pieza', 'puntos_por_pieza' => 10, 'puntos_por_kg' => 0,
            ]);
            foreach ([$centro, $acopio->centro] as $sede) {
                if (! DB::table('centro_materiales')->where('centro_id', $sede->id)->where('material_id', $material->id)->exists()) {
                    $sede->materiales()->attach($material->id, ['aceptado' => true]);
                }
            }
            $beneficio = Beneficio::firstOrCreate(['nombre' => 'Compostera · Demostración'], [
                'descripcion' => 'Beneficio ficticio para verificar los canjes.', 'puntos' => 10, 'stock' => 3,
            ]);
            $campana = Campana::firstOrCreate(['nombre' => 'Retorno de envases · Demostración'], [
                'descripcion' => 'Actividad ficticia de separación y reutilización de envases.',
                'estado' => 'Publicado', 'desde' => today(), 'hasta' => today()->addMonth(),
            ]);
            if ($campana->wasRecentlyCreated) {
                $campana->materiales()->attach($material);
                $campana->centros()->attach($centro);
            }
            Taller::firstOrCreate(['nombre' => 'Iniciación al compostaje · Demostración'], [
                'descripcion' => 'Taller ficticio sin formulario de inscripción.', 'fecha' => today()->addWeek(),
                'horario' => '10:00 a 11:00', 'ubicacion' => 'Huerto Circular · Demostración', 'cupo' => 12, 'estado' => 'Borrador',
            ]);

            foreach (['Validado' => 'Jardines', 'Pendiente' => 'Senderos', 'Rechazado' => 'Arboledas'] as $estado => $colonia) {
                $email = 'eco8b-'.strtolower($colonia).'@example.test';
                $persona = User::query()->where('email', $email)->first();
                if (! $persona) {
                    $persona = new User(['name' => 'Ciudadano '.$colonia.' · Demostración', 'email' => $email, 'password' => Str::password(24)]);
                    $persona->forceFill(['rol' => 'CIUDADANO', 'colonia' => $colonia.' · Demo'])->save();
                }
                if ($persona->wasRecentlyCreated) {
                    $solicitud = (string) Str::uuid();
                    $operaciones->registrar($acopio, $persona->email, $material->id, 3000, $solicitud);
                    if ($estado !== 'Pendiente') {
                        $id = Reciclaje::query()->where('solicitud', $solicitud)->sole()->id;
                        $operaciones->resolver($acopio, $id, $estado);
                    }
                    if ($estado === 'Validado') {
                        $operaciones->canjear($admin, $persona->public_id, $beneficio->id, (string) Str::uuid());
                    }
                }
            }
        });
    }
}
