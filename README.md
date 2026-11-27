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

## Flujo de trabajo con Git

- `main` contiene la versión estable.
- `develop` es la rama de integración.
- Las ramas `feature/<nombre>` se abren desde `develop` para el trabajo individual y se integran a través de pull requests.
