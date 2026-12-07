<?php

use App\Http\Controllers\RecuperacionController;
use App\Services\CorreoDeCuenta;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\Support\MySqlEcoSuma;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';

try {
    $app->make(Kernel::class)->bootstrap();
    MySqlEcoSuma::conectar();
    config(['cache.default' => 'database', 'mail.default' => 'array']);
    Mail::fake();
    $datos = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
    app(RecuperacionController::class)->actualizar(Request::create('/restablecer-contrasena', 'POST', $datos), app(CorreoDeCuenta::class));
    echo 'aplicada';
} catch (ValidationException) {
    echo 'rechazada';
} catch (Throwable $error) {
    fwrite(STDERR, $error::class.PHP_EOL);
    exit(1);
}
