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

## Flujo de trabajo con Git

- `main` contiene la versión estable.
- `develop` es la rama de integración.
- Las ramas `feature/<nombre>` se abren desde `develop` para el trabajo individual y se integran a través de pull requests.
