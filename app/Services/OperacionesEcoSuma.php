<?php

namespace App\Services;

use App\Auth\RolEcoSuma;
use App\Models\Beneficio;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Reciclaje;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OperacionesEcoSuma
{
    public function registrar(User $actor, string $correo, int $materialId, int $gramos, string $solicitud): void
    {
        DB::transaction(function () use ($actor, $correo, $materialId, $gramos, $solicitud): void {
            $operador = User::query()->lockForUpdate()->findOrFail($actor->id);
            $centro = $this->centro($operador);
            $previa = Reciclaje::query()->with('ciudadano')->where('registrado_por', $operador->id)->where('solicitud', $solicitud)->first();
            if ($previa) {
                abort_unless($previa->centro_id === $centro && $previa->material_id === $materialId
                    && $previa->gramos === $gramos && $previa->ciudadano->email === $correo, 409);

                return;
            }

            $material = Material::query()->where('activo', true)->find($materialId);
            $ciudadano = User::query()->where('rol', RolEcoSuma::Ciudadano->value)->where('activo', true)->where('email', $correo)->first();
            if (! $material || ! $ciudadano) {
                throw ValidationException::withMessages(['entrega' => 'El material o ciudadano seleccionado ya no está disponible.']);
            }

            $ciudadano->reciclajes()->create([
                'centro_id' => $centro, 'material_id' => $material->id, 'gramos' => $gramos,
                'registrado_por' => $operador->id, 'tasa_por_kg' => $material->puntos_por_kg, 'solicitud' => $solicitud,
            ]);
        }, 3);
    }

    public function resolver(User $actor, int $id, string $estado): void
    {
        $centro = $this->centro($actor);

        DB::transaction(function () use ($actor, $centro, $id, $estado): void {
            $entrega = Reciclaje::query()->where('centro_id', $centro)->lockForUpdate()->findOrFail($id);
            if ($entrega->estado !== 'Pendiente') {
                throw ValidationException::withMessages(['entrega' => 'Esta entrega ya fue procesada.']);
            }

            $puntos = $estado === 'Validado' ? intdiv($entrega->gramos * $entrega->tasa_por_kg, 1000) : 0;
            $entrega->update(['estado' => $estado, 'puntos' => $puntos, 'resuelto_por' => $actor->id, 'resuelto_en' => now()]);

            if ($puntos > 0) {
                $usuario = User::query()->lockForUpdate()->findOrFail($entrega->usuario_id);
                $usuario->movimientos()->create(['reciclaje_id' => $entrega->id, 'puntos' => $puntos]);
            }
        }, 3);
    }

    public function canjear(User $actor, int $beneficioId, string $solicitud): void
    {
        abort_unless($actor->activo && $actor->rol === RolEcoSuma::Ciudadano, 403);

        DB::transaction(function () use ($actor, $beneficioId, $solicitud): void {
            $usuario = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_unless($usuario->activo && $usuario->rol === RolEcoSuma::Ciudadano, 403);
            $previo = $usuario->canjes()->where('solicitud', $solicitud)->first();
            if ($previo) {
                abort_unless((int) $previo->beneficio_id === $beneficioId, 409);

                return;
            }

            $beneficio = Beneficio::query()->lockForUpdate()->findOrFail($beneficioId);
            if (! $beneficio->activo || $beneficio->stock < 1 || $beneficio->puntos < 1) {
                throw ValidationException::withMessages(['canje' => 'Este beneficio ya no está disponible.']);
            }
            if ($usuario->movimientos()->sum('puntos') < $beneficio->puntos) {
                throw ValidationException::withMessages(['canje' => 'No tienes suficientes EcoPuntos para este beneficio.']);
            }

            $canje = $usuario->canjes()->create(['beneficio_id' => $beneficio->id, 'puntos' => $beneficio->puntos, 'solicitud' => $solicitud]);
            $usuario->movimientos()->create(['canje_id' => $canje->id, 'puntos' => -$beneficio->puntos]);
            $beneficio->decrement('stock');
        }, 3);
    }

    private function centro(User $actor): int
    {
        abort_unless($actor->activo && $actor->rol === RolEcoSuma::Acopio
            && $actor->centro_id && CentroAcopio::query()->where('activo', true)->whereKey($actor->centro_id)->exists(), 403);

        return $actor->centro_id;
    }
}
