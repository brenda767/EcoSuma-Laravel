<?php

use App\Models\User;
use App\Services\OperacionesEcoSuma;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;
use Tests\Support\MySqlEcoSuma;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';

try {
    $app->make(Kernel::class)->bootstrap();
    MySqlEcoSuma::conectar();
    [$operacion, $actorId, $recurso, $solicitud] = array_slice($argv, 1);
    $actor = User::query()->findOrFail($actorId);
    $servicio = $app->make(OperacionesEcoSuma::class);

    match ($operacion) {
        'registrar' => $servicio->registrar($actor, $argv[5], (int) $recurso, 2000, $solicitud),
        'validar' => $servicio->resolver($actor, (int) $recurso, 'Validado'),
        'canjear' => $servicio->canjear($actor, (int) $recurso, $solicitud),
    };
    echo 'aplicada';
} catch (ValidationException) {
    echo 'rechazada';
} catch (Throwable $error) {
    fwrite(STDERR, $error::class.PHP_EOL);
    exit(1);
}
