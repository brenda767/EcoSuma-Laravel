<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

final class CrearAdministradorEcoSuma extends Command
{
    protected $signature = 'ecosuma:crear-administrador';

    protected $description = 'Crear el administrador inicial de EcoSuma en produccion';

    public function handle(): int
    {
        if (! app()->environment('production')) {
            $this->error('Este comando es exclusivo de produccion.');

            return self::FAILURE;
        }

        if (User::query()->where('rol', 'ADMINISTRADOR')->exists()) {
            $this->error('Ya existe un administrador.');

            return self::FAILURE;
        }

        $nombre = trim((string) $this->ask('Nombre del administrador'));
        $correo = strtolower(trim((string) $this->ask('Correo electronico')));
        $password = $this->secret('Contrasena (minimo 12 caracteres)', false);
        $confirmacion = $this->secret('Confirmar contrasena', false);

        $validator = Validator::make([
            'name' => $nombre,
            'email' => $correo,
            'password' => $password,
            'password_confirmation' => $confirmacion,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $usuario = new User();
        $usuario->name = $nombre;
        $usuario->email = $correo;
        $usuario->password = $password;
        $usuario->rol = 'ADMINISTRADOR';
        $usuario->activo = true;
        $usuario->centro_id = null;
        $usuario->password_pending = false;
        $usuario->save();

        $this->info('Administrador creado correctamente.');

        return self::SUCCESS;
    }
}
