<?php

declare(strict_types=1);

namespace App\Services\Ktor;

use App\Auth\RolEcoSuma;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use JsonException;

final readonly class SesionWeb
{
    private const CLAVE = 'ecosuma.ktor.web';

    private function __construct(public string $token, public RolEcoSuma $rol, public string $nombre,
        public ?int $id = null, public ?string $correo = null) {}

    public static function registrar(Request $request, array $respuesta): void
    {
        $usuario = $respuesta['user'] ?? null;
        $sesion = $usuario instanceof \stdClass && is_int($usuario->id ?? null) && $usuario->id > 0
            && ($respuesta['success'] ?? null) === true
            ? self::validar($respuesta['token'] ?? null, $usuario->role ?? null, $usuario->fullName ?? null, $usuario->id, $usuario->email ?? null)
            : null;
        if ($sesion === null) {
            throw new KtorException(502, 'EcoSuma devolvió una sesión incompatible.');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(self::CLAVE, Crypt::encryptString(json_encode(
            [$sesion->token, $sesion->rol->value, $sesion->nombre, $sesion->id, $sesion->correo], JSON_THROW_ON_ERROR,
        )));
    }

    public static function actual(Request $request): ?self
    {
        $cifrada = $request->session()->get(self::CLAVE);
        if (! is_string($cifrada)) {
            return null;
        }

        try {
            $datos = json_decode(Crypt::decryptString($cifrada), true, 8, JSON_THROW_ON_ERROR);
            if (is_array($datos) && array_is_list($datos) && in_array(count($datos), [3, 5], true)) {
                return self::validar(...$datos);
            }
        } catch (DecryptException|JsonException) {
            $request->session()->forget(self::CLAVE);
        }

        return null;
    }

    public function esAdministrador(): bool
    {
        return $this->rol === RolEcoSuma::Administrador;
    }

    private static function validar(mixed $token, mixed $rol, mixed $nombre, mixed $id = null, mixed $correo = null): ?self
    {
        $rol = is_string($rol) ? RolEcoSuma::tryFrom($rol) : null;
        if (($rol !== RolEcoSuma::Administrador && $rol !== RolEcoSuma::Acopio)
            || ! is_string($token) || ! preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D', $token)
            || ! is_string($nombre) || trim($nombre) === '') {
            return null;
        }

        return new self($token, $rol, $nombre, is_int($id) && $id > 0 ? $id : null,
            is_string($correo) ? $correo : null);
    }
}
