<?php

namespace App\Services;

use App\Mail\CorreoEcoSuma;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Symfony\Component\Mime\Address;

final class CorreoDeCuenta
{
    public function recuperar(User $usuario, #[\SensitiveParameter] string $token, TrazaCorreoCuenta $traza): void
    {
        $this->enviarEnlace($usuario, $token, 'Recupera tu contraseña de EcoSuma',
            'Recibimos una solicitud para restablecer la contraseña de tu cuenta.', 'Restablecer contraseña', $traza);
    }

    public function bienvenida(User $usuario, string $centro, #[\SensitiveParameter] string $token, TrazaCorreoCuenta $traza): string
    {
        return $this->enviarEnlace($usuario, $token, 'Te damos la bienvenida a EcoSuma',
            "Tu cuenta de acopio está asignada a «{$centro}». Establece tu contraseña para ingresar al panel.",
            'Establecer mi contraseña', $traza);
    }

    public function claveCambiada(User $usuario): void
    {
        $this->aviso($usuario, 'Se cambió tu contraseña de EcoSuma',
            'La contraseña de tu cuenta se actualizó correctamente.');
    }

    public function google(User $usuario, bool $vinculada): void
    {
        $this->aviso($usuario,
            $vinculada ? 'Google se vinculó a tu cuenta EcoSuma' : 'Google se desvinculó de tu cuenta EcoSuma',
            $vinculada ? 'Ya puedes entrar a EcoSuma Web con la cuenta de Google vinculada.'
                : 'Puedes seguir entrando a EcoSuma Web con tu correo y contraseña.');
    }

    public function correoCambiado(User $usuario, string $anterior): void
    {
        $this->aviso($usuario, 'Se cambió el correo de tu cuenta EcoSuma',
            'El correo de acceso de tu cuenta se actualizó. Si autorizaste el cambio, usa tu nuevo correo.', $anterior);
        $this->aviso($usuario, 'Nuevo correo de acceso a EcoSuma',
            'Esta dirección es ahora el correo de acceso de tu cuenta EcoSuma.');
    }

    private function enviarEnlace(User $usuario, #[\SensitiveParameter] string $token, string $asunto, string $detalle, string $accion, TrazaCorreoCuenta $traza): string
    {
        $broker = config('auth.defaults.passwords');
        $minutos = config("auth.passwords.{$broker}.expire");
        $url = rtrim(config('app.url'), '/').route('password.reset', [
            'token' => $token,
            'email' => $usuario->getEmailForPasswordReset(),
        ], false);

        return $this->enviar($usuario->email, new CorreoEcoSuma($asunto, $usuario->name, [
            $detalle,
            "El enlace vence en {$minutos} minutos y es de un solo uso.",
            'Si no esperabas este correo, puedes ignorarlo.',
        ], $accion, $url), $traza);
    }

    private function aviso(User $usuario, string $asunto, string $detalle, ?string $destino = null): void
    {
        $this->enviar($destino ?? $usuario->email, new CorreoEcoSuma($asunto, $usuario->name, [
            $detalle,
            'Si no reconoces esta actividad, comunícate con la administración de EcoSuma.',
        ]));
    }

    private function habilitado(): bool
    {
        // El transporte log guardaría enlaces de acceso en texto plano.
        return config('mail.default') !== 'log' || app()->environment('testing');
    }

    private function enviar(string $destino, CorreoEcoSuma $correo, ?TrazaCorreoCuenta $traza = null): string
    {
        $traza?->registrar('servicio_ejecutado');
        if (! $this->habilitado()) {
            $traza?->registrar('transporte_omitido');
            return 'omitido';
        }

        try {
            $envio = Mail::to($destino)->send($correo);
            if (Mail::isFake()) {
                $traza?->registrar('transporte_simulado');
                return 'simulado';
            }
            if ($envio === null) {
                $traza?->registrar('envio_cancelado');
                return 'error';
            }

            $sobre = $envio->getSymfonySentMessage()->getEnvelope();
            $destinos = array_map(fn (Address $direccion) => mb_strtolower($direccion->getAddress()), $sobre->getRecipients());
            $coincide = $destinos === [mb_strtolower($destino)];
            if (Mail::mailer()->getSymfonyTransport() instanceof SmtpTransport) {
                $traza?->registrar('smtp_aceptado', ['destino_coincide' => $coincide]);
                return $coincide ? 'smtp_aceptado' : 'destino_distinto';
            }
            $traza?->registrar('transporte_no_smtp', ['destino_coincide' => $coincide]);
            return 'omitido';
        } catch (TransportExceptionInterface $error) {
            $codigo = (int) $error->getCode();
            $traza?->registrar('fallo_transporte', ['tipo' => $error::class, 'codigo_smtp' => $codigo >= 400 && $codigo < 600 ? $codigo : null]);
            if ($traza === null) {
                logger()->warning('EcoSuma no pudo entregar un correo de cuenta.', ['tipo_error' => $error::class]);
            }
            return 'error';
        }
    }
}
