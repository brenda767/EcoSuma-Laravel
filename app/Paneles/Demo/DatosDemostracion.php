<?php

namespace App\Paneles\Demo;

use App\Auth\IdentidadEcoSuma;
use App\Auth\RolEcoSuma;
use App\Paneles\DatosPanel;
use App\Policies\AccesoEcoSumaPolicy;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final readonly class DatosDemostracion implements DatosPanel
{
    public const CENTROS = [11 => 'Aula Verde (demo)', 12 => 'Patio Circular (demo)'];
    public const CIUDADANOS = [101 => 'Alex Demo', 102 => 'Sam Demo'];
    public const TASAS = ['Papel' => 8, 'PET' => 14, 'Aluminio' => 20];

    public function __construct(private Request $request, private AccesoEcoSumaPolicy $politica) {}

    public function reciclajes(IdentidadEcoSuma $actor): array
    {
        return array_values(array_filter($this->estado()['reciclajes'], fn (array $fila): bool => match ($actor->rol) {
            RolEcoSuma::Ciudadano => $this->politica->consultarActividadPropia($actor, $fila['usuario_id']),
            RolEcoSuma::Acopio => $this->politica->gestionarCentro($actor, $fila['centro_id']),
            RolEcoSuma::Administrador => $this->politica->consultarInformacionGeneral($actor),
        }));
    }

    public function movimientos(IdentidadEcoSuma $actor): array
    {
        abort_unless($this->politica->consultarActividadPropia($actor, $actor->id), 403);

        return $this->estado()['movimientos'][$actor->id] ?? [];
    }

    public function beneficios(IdentidadEcoSuma $actor): array
    {
        abort_unless($actor->rol === RolEcoSuma::Ciudadano, 403);

        return [
            ['nombre' => 'Taller de huerto', 'descripcion' => 'Cupo en una sesión de cultivo urbano.', 'puntos' => 50],
            ['nombre' => 'Kit reutilizable', 'descripcion' => 'Bolsa de tela y vaso reutilizable.', 'puntos' => 90],
            ['nombre' => 'Actividad de compostaje', 'descripcion' => 'Participación en una práctica guiada.', 'puntos' => 120],
        ];
    }

    public function canjes(IdentidadEcoSuma $actor): array
    {
        abort_unless($this->politica->consultarActividadPropia($actor, $actor->id), 403);

        return $actor->id === 101
            ? [['beneficio' => 'Taller de huerto', 'puntos' => 50, 'estado' => 'Completado', 'fecha' => '2026-11-21']]
            : [];
    }

    public function usuarios(IdentidadEcoSuma $actor): array
    {
        abort_unless($this->politica->consultarInformacionGeneral($actor), 403);

        return $this->estado()['usuarios'];
    }

    public function registrarEntrega(IdentidadEcoSuma $actor, int $ciudadano, string $material, float $kilos): void
    {
        $centro = $actor->centroId;
        abort_unless($centro !== null && $this->politica->gestionarCentro($actor, $centro), 403);
        $estado = $this->estado();
        $id = max(array_keys($estado['reciclajes'])) + 1;
        $estado['reciclajes'][$id] = self::entrega($id, $ciudadano, $centro, $material, $kilos, 'Pendiente', now()->toDateString());
        $this->guardar($estado);
    }

    public function resolverEntrega(IdentidadEcoSuma $actor, int $registro, string $estado): void
    {
        $datos = $this->estado();
        $fila = $datos['reciclajes'][$registro] ?? abort(404);
        abort_unless($this->politica->gestionarCentro($actor, $fila['centro_id']), 403);
        abort_unless($fila['estado'] === 'Pendiente', 409);
        $datos['reciclajes'][$registro]['estado'] = $estado;

        if ($estado === 'Validado') {
            $puntos = (int) ($fila['kilos'] * self::TASAS[$fila['material']]);
            if ($puntos > 0) {
                $movimientos = $datos['movimientos'][$fila['usuario_id']] ?? [];
                array_unshift($movimientos, ['concepto' => 'Entrega de '.$fila['material'], 'puntos' => $puntos, 'fecha' => now()->toDateString()]);
                $datos['movimientos'][$fila['usuario_id']] = $movimientos;
            }
        }

        $this->guardar($datos);
    }

    public function crearPersonal(IdentidadEcoSuma $actor, string $nombre, string $correo, int $centro): void
    {
        abort_unless($this->politica->crearPersonalAcopio($actor), 403);
        $datos = $this->estado();
        $correo = strtolower($correo);
        if (in_array($correo, array_column($datos['usuarios'], 'correo'), true)) {
            throw ValidationException::withMessages(['correo' => 'Ese correo ficticio ya está registrado.']);
        }

        $datos['usuarios'][] = ['nombre' => $nombre, 'correo' => $correo, 'rol' => 'ACOPIO', 'centro' => self::CENTROS[$centro]];
        $this->guardar($datos);
    }

    private function estado(): array
    {
        return $this->request->session()->get('ecosuma.demo.datos', [
            'reciclajes' => [
                301 => self::entrega(301, 101, 11, 'PET', 6.5, 'Validado', '2026-11-18'),
                302 => self::entrega(302, 101, 12, 'Papel', 4, 'Validado', '2026-11-20'),
                303 => self::entrega(303, 101, 11, 'Aluminio', 1.4, 'Pendiente', '2026-11-24'),
                304 => self::entrega(304, 102, 12, 'PET', 2.5, 'Pendiente', '2026-11-25'),
            ],
            'movimientos' => [101 => [
                ['concepto' => 'Canje de taller de huerto', 'puntos' => -50, 'fecha' => '2026-11-21'],
                ['concepto' => 'Entrega de Papel', 'puntos' => 32, 'fecha' => '2026-11-20'],
                ['concepto' => 'Entrega de PET', 'puntos' => 91, 'fecha' => '2026-11-18'],
            ]],
            'usuarios' => [
                ['nombre' => 'Alex Demo', 'correo' => 'alex@example.test', 'rol' => 'CIUDADANO', 'centro' => '—'],
                ['nombre' => 'Sam Demo', 'correo' => 'sam@example.test', 'rol' => 'CIUDADANO', 'centro' => '—'],
                ['nombre' => 'Ari Demo', 'correo' => 'ari@example.test', 'rol' => 'ACOPIO', 'centro' => self::CENTROS[11]],
                ['nombre' => 'Noa Demo', 'correo' => 'noa@example.test', 'rol' => 'ADMINISTRADOR', 'centro' => '—'],
            ],
        ]);
    }

    private function guardar(array $estado): void
    {
        $this->request->session()->put('ecosuma.demo.datos', $estado);
    }

    private static function entrega(int $id, int $usuario, int $centro, string $material, float $kilos, string $estado, string $fecha): array
    {
        return [
            'id' => $id, 'usuario_id' => $usuario, 'centro_id' => $centro,
            'material' => $material, 'centro' => self::CENTROS[$centro], 'kilos' => $kilos,
            'estado' => $estado, 'fecha' => $fecha,
        ];
    }
}
