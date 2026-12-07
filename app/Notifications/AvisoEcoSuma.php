<?php

namespace App\Notifications;

use App\Events\OperacionEcoSuma;
use Illuminate\Notifications\Notification;

final class AvisoEcoSuma extends Notification
{
    public function __construct(private readonly OperacionEcoSuma $evento) {}

    public function via(object $destinatario): array
    {
        return ['database'];
    }

    public function toDatabase(object $destinatario): array
    {
        return ['tipo' => $this->evento->tipo, 'mensaje' => $this->evento->mensaje, 'destino' => $this->evento->destino, 'evento' => $this->evento->clave];
    }
}
