<?php

namespace App\Auth;

enum RolEcoSuma: string
{
    case Ciudadano = 'CIUDADANO';
    case Acopio = 'ACOPIO';
    case Administrador = 'ADMINISTRADOR';
}
