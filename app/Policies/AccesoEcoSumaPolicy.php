<?php

namespace App\Policies;

use App\Auth\IdentidadEcoSuma;
use App\Auth\RolEcoSuma;

final class AccesoEcoSumaPolicy
{
    public function verPanel(IdentidadEcoSuma $identidad, RolEcoSuma $rol): bool
    {
        return $identidad->rol === $rol;
    }

    public function consultarActividadPropia(IdentidadEcoSuma $identidad, int $usuarioId): bool
    {
        return $identidad->rol === RolEcoSuma::Ciudadano && $identidad->id === $usuarioId;
    }

    public function gestionarCentro(IdentidadEcoSuma $identidad, int $centroId): bool
    {
        return $identidad->rol === RolEcoSuma::Acopio && $identidad->centroId === $centroId;
    }

    public function consultarInformacionGeneral(IdentidadEcoSuma $identidad): bool
    {
        return $identidad->rol === RolEcoSuma::Administrador;
    }

    public function crearPersonalAcopio(IdentidadEcoSuma $identidad): bool
    {
        return $identidad->rol === RolEcoSuma::Administrador;
    }
}
