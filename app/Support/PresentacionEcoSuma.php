<?php

namespace App\Support;

final class PresentacionEcoSuma
{
    public static function texto(mixed $valor): mixed
    {
        if (! is_string($valor)) {
            return $valor;
        }

        return match ($valor) {
            'Aula Verde · Demostración' => 'Aula Verde',
            'Huerto Circular · Demostración' => 'Huerto Circular',
            'ACOPIO · Demostración', 'ACOPIO' => 'Equipo de acopio',
            'ADMINISTRADOR · Demostración', 'ADMINISTRADOR' => 'Administración',
            'Envases retornables · Demostración' => 'Envases retornables',
            'Compostera · Demostración' => 'Compostera',
            'Taller de huerto · Demostración' => 'Taller de huerto',
            'Retorno de envases · Demostración' => 'Retorno de envases',
            'Iniciación al compostaje · Demostración' => 'Iniciación al compostaje',
            'Dirección ficticia para la demostración' => 'Dirección no registrada',
            'Demostración' => 'Reciclables',
            default => $valor,
        };
    }
}
