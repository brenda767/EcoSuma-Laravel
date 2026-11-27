# EcoSuma Web

EcoSuma Web es una aplicación universitaria para registrar reciclajes, acreditar EcoPuntos y canjear beneficios. Funciona de forma independiente sobre MySQL local.

## Tecnologías

- Laravel 13 y PHP, con arquitectura monolítica MVC.
- Blade, Vite y Tailwind CSS para las interfaces.
- MySQL para la persistencia y PHPUnit para las pruebas.
- Composer, npm y Git para dependencias y control de versiones.

## Requisitos

- PHP 8.5 recomendado, con PDO, pdo_mysql, OpenSSL, Mbstring, cURL, Fileinfo, XML y ZIP. Habilita también pdo_sqlite para la suite automatizada habitual.
- Composer 2, Node.js 22.12 o posterior, npm y Git.
- MySQL 8.0 con InnoDB. Cuenta de base de datos limitada a la base dedicada de EcoSuma.

## Instalación local en Windows

Prepara una base MySQL vacía llamada `ecosuma_laravel` en `127.0.0.1` y una cuenta con permisos sobre esa base. Copia `.env.example` a `.env` en la primera instalación. Configura `APP_ENV=local`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE=ecosuma_laravel`, el puerto local y las credenciales de esa cuenta. Deja `DB_URL` y `DB_SOCKET` vacíos. Desde la raíz del repositorio:

```powershell
composer install
php artisan key:generate
php artisan ecosuma:preparar --demo
npm.cmd ci
npm.cmd run build
php artisan test
php artisan serve --host=127.0.0.1 --port=8004
```

Usa `key:generate` solo para una instalación nueva. Si Laravel tiene la configuración en caché, ejecuta `php artisan config:clear` antes de preparar la base. `ecosuma:preparar` verifica el entorno, el host, el puerto y la base seleccionada antes de migrar. La opción `--demo` agrega materiales, un centro, un beneficio y tres cuentas ficticias con contraseñas aleatorias. El seeder exige el entorno local y la base dedicada incluso al invocarlo directamente. Los accesos iniciales se guardan en `storage/app/private/ecosuma-demo-access.txt`, excluido de Git y fuera del directorio público. Ejecuta esa opción una sola vez. Las siguientes ejecuciones de `ecosuma:preparar` aplican solo migraciones pendientes.

## Reinicio de la instancia local en Windows

La instancia aislada de este equipo escucha en `127.0.0.1:3317` y utiliza `%LOCALAPPDATA%\EcoSuma-MySQL-local\my.ini`. Conserva ese directorio de datos, el archivo de configuración y el `.env` local. Después de reiniciar la computadora, ejecuta desde la raíz del proyecto:

```powershell
$ini = Join-Path $env:LOCALAPPDATA 'EcoSuma-MySQL-local\my.ini'
$mysqld = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqld.exe'
if (-not (Test-NetConnection 127.0.0.1 -Port 3317 -InformationLevel Quiet)) {
    Start-Process -FilePath $mysqld -ArgumentList ('--defaults-file="' + $ini + '"') -WindowStyle Hidden
}
Test-NetConnection 127.0.0.1 -Port 3317 -InformationLevel Quiet
php artisan serve --host=127.0.0.1 --port=8004
```

El último chequeo de conectividad debe devolver `True` antes de abrir Laravel. Si MySQL todavía está arrancando, repite el chequeo. Abre [EcoSuma Web](http://127.0.0.1:8004). El reinicio normal utiliza las migraciones y datos ya guardados. Si hay migraciones nuevas, ejecuta `php artisan ecosuma:preparar` por separado.

## Flujo local

Las rutas públicas `/materiales` y `/centros-acopio` leen MySQL local. El inicio de sesión en `/iniciar-sesion` usa el guard de sesión de Laravel y el hash de la contraseña. En `/registro` se crean únicamente cuentas ciudadanas. Los paneles están en `/panel/ciudadano`, `/panel/acopio` y `/panel/administrador`.

1. Entra con la cuenta de acopio y registra una entrega para el correo de la cuenta ciudadana. Valídala desde el mismo centro.
2. Entra con la cuenta ciudadana y consulta el saldo. Con la semilla inicial, 2 kg de PET otorgan 28 EcoPuntos y el beneficio de ejemplo cuesta 25.
3. Canjea el beneficio y vuelve a iniciar sesión. El canje, el débito y el stock se guardan en MySQL en una misma transacción.
4. Entra con la cuenta administradora para consultar entregas y reportes, o dar de alta personal de acopio con un centro activo.

La tasa por kilogramo se conserva en cada entrega y los puntos se redondean hacia abajo al validar. El saldo se calcula con los movimientos persistentes. Una clave de solicitud evita repetir la entrega o el canje al reenviar el mismo formulario. La sesión se regenera al autenticar, el cierre la invalida y las solicitudes de escritura conservan la protección CSRF. Si en el futuro se usa HTTPS, configura `SESSION_SECURE_COOKIE=true`; Laravel usa las opciones HTTP-only y SameSite Lax de manera predeterminada.

## Pruebas automatizadas

`php artisan test` valida la aplicación con SQLite en memoria. `npm run build` comprueba la compilación del frontend.

Para probar concurrencia y restricciones de MySQL, prepara otra instancia en loopback con la base `ecosuma_laravel_test` y la cuenta `ecosuma_test`, con permisos únicamente sobre esa base. Define en el proceso de PowerShell `ECOSUMA_TEST_MYSQL_PORT`, `ECOSUMA_TEST_MYSQL_DATADIR` con el directorio real de datos y `ECOSUMA_TEST_MYSQL_PASSWORD` desde tu almacén local de secretos. Después ejecuta:

```powershell
php artisan test tests/Integration
```

La suite verifica el puerto, el nombre de la base y el directorio antes de migrar. Genera sus propios datos ficticios y utiliza procesos PHP independientes para verificar bloqueos de InnoDB.

## Integración futura con Ktor

El adaptador Ktor y su configuración `KTOR_API_URL` siguen disponibles para una integración posterior. El catálogo activo usa `CatalogoLocal` y las operaciones se ejecutan en una sola base local. Las pruebas del adaptador HTTP siguen usando respuestas simuladas.

## Demostración local de los módulos

En el `.env` local agrega `ECOSUMA_DEMO=true` y conserva `APP_ENV=local`. Utiliza sesiones del lado del servidor, por ejemplo `SESSION_DRIVER=file`. Si está activa la caché de configuración, aplica el cambio con `php artisan config:clear`. Inicia Laravel con `php artisan serve --host=127.0.0.1` y abre [la demostración](http://127.0.0.1:8000/demo). El middleware devuelve 404 en producción aunque el indicador esté activo y exige tanto cliente como host de loopback en desarrollo.

Elige un perfil en `/demo`. Desde `/demo/panel`, Ciudadano consulta reciclajes, EcoPuntos, beneficios y canjes propios. Acopio registra, valida o rechaza entregas del centro de demostración asignado. Administrador filtra consultas y reportes generales, y agrega personal ficticio con correos terminados en `.test`. Cambiar de perfil conserva los cambios de esa sesión y salir reinicia la demostración. Las identidades de demostración no conceden acceso a `/panel/*`.

`DatosPanel` es el contrato del modo de demostración en sesión. Los catálogos públicos y las rutas autenticadas del modo funcional usan modelos Eloquent de la base local.

## Flujo de trabajo con Git

- `main` contiene la versión estable.
- `develop` es la rama de integración.
- Las ramas `feature/<nombre>` se abren desde `develop` para el trabajo individual y se integran a través de pull requests.
