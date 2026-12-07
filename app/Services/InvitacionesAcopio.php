<?php

namespace App\Services;

use App\Auth\RolEcoSuma;
use App\Models\CentroAcopio;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

final class InvitacionesAcopio
{
    public function __construct(private readonly CorreoDeCuenta $correo) {}

    public function crear(string $nombre, string $email, CentroAcopio $centro): User
    {
        $cuenta = new User(['name' => $nombre, 'email' => $email, 'password' => Str::password(48)]);
        $cuenta->forceFill(['rol' => RolEcoSuma::Acopio, 'centro_id' => $centro->id, 'password_pending' => true])->save();
        $cuenta->setRelation('centro', $centro);

        return $cuenta;
    }

    public function enviar(User $cuenta): string
    {
        $traza = new TrazaCorreoCuenta('invitacion');
        $traza->registrar('solicitud_recibida');
        return Cache::lock(self::llave($cuenta->email), 60)->get(function () use ($cuenta, $traza): string {
            $cuenta->refresh();
            if (! $cuenta->activo || ! $cuenta->password_pending || ! $cuenta->centro?->activo) {
                $traza->registrar('cuenta_no_elegible');
                return 'La cuenta no tiene una invitación pendiente que se pueda enviar.';
            }

            $traza->registrar('cuenta_elegible', ['rol' => $cuenta->rol->value]);
            $resultado = Password::sendResetLink(['email' => $cuenta->email], function (User $destino, #[\SensitiveParameter] string $token) use ($traza): string {
                $traza->registrar('token_generado');
                $estado = $this->correo->bienvenida($destino, $destino->centro->nombre, $token, $traza);
                self::registrarEnvio($destino, $estado);

                return match ($estado) {
                    'smtp_aceptado' => 'El servidor SMTP aceptó la invitación. La recepción aún debe comprobarse.',
                    'simulado' => 'Invitación simulada.',
                    default => 'La invitación sigue pendiente. El servidor de correo no confirmó su aceptación.',
                };
            });

            if ($resultado === Password::RESET_THROTTLED) {
                $traza->registrar('limite_broker');
                return 'Espera un minuto antes de volver a solicitar una invitación.';
            }

            return $resultado;
        }) ?: 'Ya hay una solicitud en curso. Inténtalo de nuevo en un momento.';
    }

    public static function registrarEnvio(User $cuenta, string $estado): void
    {
        $cuenta->forceFill(['invitation_delivery' => $estado, 'invitation_attempted_at' => now()])->save();
    }

    public static function llave(string $email): string
    {
        return 'ecosuma-reset:'.hash('sha256', mb_strtolower($email));
    }
}
