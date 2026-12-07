<?php

namespace App\Services;

use App\Auth\RolEcoSuma;
use App\Events\OperacionEcoSuma;
use App\Models\Beneficio;
use App\Models\Canje;
use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\Reciclaje;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class OperacionesEcoSuma
{
    public function registrarLote(User $actor, array $datos): void
    {
        DB::transaction(function () use ($actor, $datos): void {
            $operador = User::query()->lockForUpdate()->findOrFail($actor->id);
            $centro = $this->centro($operador);
            $huella = hash('sha256', json_encode($datos, JSON_THROW_ON_ERROR));
            $previo = DB::table('entregas_lote')->where('operador_id', $operador->id)->where('solicitud', $datos['solicitud'])->first();
            if ($previo) {
                abort_unless((int) $previo->centro_id === $centro && hash_equals($previo->huella, $huella), 409);
                return;
            }
            $ciudadano = User::query()->where('activo', true)->where('rol', 'CIUDADANO')->find($datos['ciudadano_id']);
            if (! $ciudadano) {
                throw ValidationException::withMessages(['ciudadano_id' => 'Selecciona un ciudadano activo de la lista.']);
            }
            $lote = DB::table('entregas_lote')->insertGetId([
                'operador_id' => $operador->id, 'centro_id' => $centro, 'solicitud' => $datos['solicitud'], 'huella' => $huella,
            ]);
            foreach ($datos['lineas'] as $linea) {
                $solicitud = (string) Str::uuid();
                $entrega = $this->registrar($operador, $ciudadano->public_id, (int) $linea['material'],
                    (int) round((float) $linea['cantidad'] * 1000), $solicitud, $datos['estado'] === 'Pendiente');
                $entrega->update(['lote_id' => $lote]);
                if ($datos['estado'] !== 'Pendiente') {
                    $this->resolver($operador, $entrega->id, $datos['estado'], $datos['motivo'] ?? null);
                }
            }
        }, 3);
    }

    public function registrar(User $actor, string $correo, int $materialId, int $cantidadMil, string $solicitud, bool $avisarPendiente = true): Reciclaje
    {
        return DB::transaction(function () use ($actor, $correo, $materialId, $cantidadMil, $solicitud, $avisarPendiente): Reciclaje {
            $operador = User::query()->lockForUpdate()->findOrFail($actor->id);
            $centro = CentroAcopio::query()->lockForUpdate()->findOrFail($this->centro($operador));
            abort_unless($centro->activo, 403);
            $previa = Reciclaje::query()->with('ciudadano')->where('registrado_por', $operador->id)->where('solicitud', $solicitud)->first();
            if ($previa) {
                $cantidadPrevia = $previa->unidad === 'pieza' ? $previa->piezas * 1000 : $previa->gramos;
                abort_unless($previa->centro_id === $centro->id && $previa->material_id === $materialId
                    && $cantidadPrevia === $cantidadMil && in_array(strtolower($correo), [$previa->ciudadano->email, $previa->ciudadano->public_id,
                        strtolower($previa->ciudadano->codigo_ciudadano)], true), 409);

                return $previa;
            }

            $material = $centro->materiales()->where('materiales.activo', true)->find($materialId);
            $ciudadano = Ciudadanos::activos($correo)->first();
            if (! $material || ! $ciudadano || $material->tasa() === null) {
                throw ValidationException::withMessages(['entrega' => 'Usa un ciudadano activo y un material vigente aceptado por este centro.']);
            }
            $porPieza = $material->unidad === 'pieza';
            if ($cantidadMil < 1 || ($porPieza && $cantidadMil % 1000 !== 0)) {
                throw ValidationException::withMessages(['cantidad' => 'Los materiales por pieza requieren una cantidad entera positiva.']);
            }

            $entrega = $ciudadano->reciclajes()->create([
                'centro_id' => $centro->id, 'material_id' => $material->id, 'gramos' => $porPieza ? 0 : $cantidadMil,
                'unidad' => $material->unidad, 'piezas' => $porPieza ? intdiv($cantidadMil, 1000) : null,
                'registrado_por' => $operador->id, 'tasa_por_kg' => $porPieza ? 0 : $material->puntos_por_kg,
                'tasa_por_pieza' => $porPieza ? $material->puntos_por_pieza : null, 'solicitud' => $solicitud,
            ]);
            OperacionEcoSuma::dispatch('entrega:'.$entrega->id, 'entrega.registrada', 'Nueva entrega de reciclaje.', '/panel/administrador/consultas', 'ADMINISTRADOR', $centro->id);
            if ($avisarPendiente) {
                OperacionEcoSuma::dispatch('entrega:pendiente:'.$entrega->id, 'entrega.pendiente', 'Hay una entrega pendiente de validación.', '/panel/acopio/reciclajes', 'ACOPIO', $centro->id);
            }
            return $entrega;
        }, 3);
    }

    public function resolver(User $actor, int $id, string $estado, ?string $motivo = null): void
    {
        $centro = $this->centro($actor);

        DB::transaction(function () use ($actor, $centro, $id, $estado, $motivo): void {
            $entrega = Reciclaje::query()->where('centro_id', $centro)->lockForUpdate()->findOrFail($id);
            if ($entrega->estado !== 'Pendiente') {
                throw ValidationException::withMessages(['entrega' => 'Esta entrega ya fue procesada.']);
            }

            $puntos = match (true) {
                $estado !== 'Validado' => 0,
                $entrega->unidad === 'pieza' => $entrega->piezas * $entrega->tasa_por_pieza,
                default => intdiv($entrega->gramos * $entrega->tasa_por_kg, 1000),
            };
            $entrega->update(['estado' => $estado, 'puntos' => $puntos, 'resuelto_por' => $actor->id, 'resuelto_en' => now(),
                'motivo_rechazo' => $estado === 'Rechazado' ? $motivo : null]);

            if ($puntos > 0) {
                $usuario = User::query()->lockForUpdate()->findOrFail($entrega->usuario_id);
                $usuario->movimientos()->create(['reciclaje_id' => $entrega->id, 'puntos' => $puntos]);
            }
            OperacionEcoSuma::dispatch('entrega:resuelta:'.$entrega->id, 'entrega.'.strtolower($estado),
                $estado === 'Validado' ? 'Entrega validada.' : 'Entrega rechazada.', '/panel/administrador/consultas', 'ADMINISTRADOR', $centro,
                ['entrega_id' => $entrega->id, 'ciudadano_id' => $entrega->usuario_id, 'ecopuntos' => $puntos]);
        }, 3);
    }

    public function canjear(User $actor, string $correo, int $beneficioId, string $solicitud): void
    {
        DB::transaction(function () use ($actor, $correo, $beneficioId, $solicitud): void {
            $operador = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_unless($operador->activo && $operador->rol === RolEcoSuma::Administrador, 403);
            $usuario = Ciudadanos::activos($correo)->lockForUpdate()->first();
            if (! $usuario) {
                throw ValidationException::withMessages(['correo' => 'No se encontró una cuenta ciudadana activa.']);
            }
            $previo = Canje::query()->where('operador_id', $operador->id)->where('solicitud', $solicitud)->first();
            if ($previo) {
                abort_unless((int) $previo->beneficio_id === $beneficioId && $previo->usuario_id === $usuario->id, 409);

                return;
            }

            $beneficio = Beneficio::query()->lockForUpdate()->findOrFail($beneficioId);
            if (! $beneficio->vigente() || $beneficio->stock < 1 || $beneficio->puntos < 1) {
                throw ValidationException::withMessages(['canje' => 'Este beneficio ya no está disponible.']);
            }
            if ($usuario->movimientos()->sum('puntos') < $beneficio->puntos) {
                throw ValidationException::withMessages(['canje' => 'No tienes suficientes EcoPuntos para este beneficio.']);
            }

            $canje = $usuario->canjes()->create([
                'beneficio_id' => $beneficio->id, 'puntos' => $beneficio->puntos, 'solicitud' => $solicitud,
                'operador_id' => $operador->id,
            ]);
            $usuario->movimientos()->create(['canje_id' => $canje->id, 'puntos' => -$beneficio->puntos]);
            $beneficio->decrement('stock');
            OperacionEcoSuma::dispatch('canje:'.$canje->id, 'canje.realizado', 'Se registró el canje '.$canje->folio_publico.'.',
                '/panel/canjes/detalle/'.$canje->id, 'ADMINISTRADOR', null,
                ['folio' => $canje->folio, 'folio_publico' => $canje->folio_publico, 'ciudadano_id' => $usuario->id, 'ecopuntos' => $beneficio->puntos]);
            if ($beneficio->stock <= 3) {
                OperacionEcoSuma::dispatch('existencias:'.$canje->id, 'beneficio.existencias',
                    $beneficio->stock === 0 ? 'Beneficio agotado.' : 'Un beneficio tiene pocas existencias.', '/panel/administrador/beneficios', 'ADMINISTRADOR');
            }
        }, 3);
    }

    public function actualizarMateriales(User $actor, array $materiales): void
    {
        DB::transaction(function () use ($actor, $materiales): void {
            $centro = CentroAcopio::query()->lockForUpdate()->findOrFail($this->centro($actor));
            abort_unless($centro->activo, 403);
            $sinAutorizacion = \App\Models\Material::query()->whereIn('id', $materiales)->where('categoria', 'Electrónicos')
                ->whereNotIn('id', DB::table('centro_materiales')->where('centro_id', $centro->id)
                    ->where('manejo_autorizado', true)->select('material_id'))->exists();
            if ($sinAutorizacion) {
                throw ValidationException::withMessages(['materiales' => 'Se requiere autorización registrada para aceptar residuos electrónicos.']);
            }
            $nuevos = array_diff($materiales, $centro->materiales()->pluck('materiales.id')->all());
            DB::table('centro_materiales')->where('centro_id', $centro->id)->whereNotIn('material_id', $materiales)->update(['aceptado' => false]);
            if ($materiales !== []) {
                DB::table('centro_materiales')->upsert(array_map(fn ($id) => [
                    'centro_id' => $centro->id, 'material_id' => (int) $id, 'aceptado' => true,
                ], $materiales), ['centro_id', 'material_id'], ['aceptado']);
            }
            foreach ($nuevos as $id) {
                OperacionEcoSuma::dispatch('material:aceptado:'.$centro->id.':'.$id.':'.Str::uuid(),
                    'material.aceptado', 'Se agregó un material aceptado.', '/panel/acopio/materiales', 'ACOPIO', $centro->id, ['material_id' => (int) $id]);
            }
        }, 3);
    }

    private function centro(User $actor): int
    {
        abort_unless($actor->activo && $actor->rol === RolEcoSuma::Acopio
            && $actor->centro_id && CentroAcopio::query()->where('activo', true)->whereKey($actor->centro_id)->exists(), 403);

        return $actor->centro_id;
    }
}
