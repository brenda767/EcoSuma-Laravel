# EcoSuma Web

EcoSuma Web es una aplicación universitaria que busca fomentar el reciclaje mediante el registro de aportes y un sistema de recompensas ambientales. El repositorio contiene la base técnica del proyecto.

## Tecnologías

- Laravel 13 y PHP, con arquitectura monolítica MVC.
- Blade, Vite y Tailwind CSS para las interfaces.
- MySQL para la persistencia y PHPUnit para las pruebas.
- Composer, npm y Git para dependencias y control de versiones.

## Requisitos

- PHP 8.5 recomendado para este entorno, con las extensiones PDO, pdo_mysql, OpenSSL, Mbstring, cURL, Fileinfo, XML y ZIP.
- Composer 2, Node.js 22.12 o posterior, npm y Git.
- MySQL 8.0 para las funciones que requieran persistencia.

## Instalación local en Windows

Desde la raíz del repositorio, ejecuta en PowerShell:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm.cmd ci
npm.cmd run build
php artisan test
php artisan serve
```

El comando de copia de la plantilla se ejecuta en la primera instalación. Abre [EcoSuma Web](http://127.0.0.1:8000) mientras el servidor esté en ejecución.

La configuración de ejemplo apunta a MySQL en `127.0.0.1:3306` y usa `ecosuma` como nombre de base de datos. Las credenciales locales se guardan únicamente en `.env`. La página inicial y las pruebas de esta fase funcionan sin una base de datos MySQL creada.

## Catálogo de Ktor

En el archivo `.env`, asigna a `KTOR_API_URL` la URL base de la API de EcoSuma, sin el sufijo `/api`. Por ejemplo, para un Ktor que ya esté en ejecución en el puerto 8080 de tu equipo, usa `KTOR_API_URL=http://127.0.0.1:8080`. Para un entorno remoto, utiliza su URL HTTPS. Si la configuración está en caché, ejecuta `php artisan config:clear` para aplicar el cambio.

Abre `/materiales` para consultar materiales y `/centros-acopio` para ver los centros o buscar por coordenadas. El catálogo utiliza las lecturas públicas de Ktor. Si falta la URL o Ktor no está disponible, la interfaz muestra un mensaje de estado. Las pruebas de catálogo simulan las respuestas de Ktor y se ejecutan con `php artisan test`.

La API llama `puntosPorKg` a la tasa del material y no incluye la unidad de medida en la respuesta. La interfaz muestra la tasa sin asignarle una unidad.

En Windows, el cliente de Ktor utiliza el almacén de certificados del sistema cuando la extensión cURL lo admite. Las solicitudes HTTPS mantienen la verificación TLS.

## Acceso web y paneles

La pantalla `/iniciar-sesion` informa que el acceso está pendiente. Laravel protege los paneles con la sesión del servidor y una política de rol. En esta fase, solo las pruebas crean una identidad de sesión. El guard Eloquent de la plantilla queda disponible en la configuración y las rutas de EcoSuma usan únicamente el contrato `IdentidadEcoSuma`. El catálogo de materiales y centros sigue disponible para visitantes.

El contrato de sesión contiene el ID canónico de Ktor, el nombre, el rol y el ID del centro cuando corresponde a ACOPIO. El middleware obtiene esos datos de la sesión y los pasa al controlador. Las políticas delimitan la actividad del ciudadano por titular, las operaciones de acopio por centro y las consultas generales y altas de personal por rol administrador.

Para habilitar el acceso real, Ktor debe verificar las credenciales contra usuarios de PostgreSQL activos mediante hashes de contraseñas, limitar los intentos de acceso y emitir una credencial de sesión verificable, de duración limitada y revocable. También debe proveer una operación de identidad que devuelva el ID canónico, el rol y la asignación de centro vigentes. Cada operación privada debe comprobar la credencial y autorizar titularidad, centro y rol en el servidor. La creación de cuentas ACOPIO debe quedar auditada.

Una vez disponible ese contrato, Laravel podrá validar la identidad con Ktor por HTTPS, regenerar el ID de sesión al autenticar y guardar la identidad y credencial de Ktor únicamente en el servidor. La sesión debe caducar con la credencial y cerrarse al revocarla o al recibir un rechazo de identidad. En producción se requiere HTTPS con `SESSION_SECURE_COOKIE=true`, cookie `HttpOnly`, `SameSite=Lax` y un almacén de sesiones del lado del servidor. El cierre local actual invalida la sesión y renueva su token CSRF. La revocación remota se incorporará junto con el contrato de Ktor.

## Flujo de trabajo con Git

- `main` contiene la versión estable.
- `develop` es la rama de integración.
- Las ramas `feature/<nombre>` se abren desde `develop` para el trabajo individual y se integran a través de pull requests.
