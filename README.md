# EcoSuma Web

EcoSuma Web es una aplicación universitaria para registrar reciclajes, acreditar EcoPuntos y canjear beneficios. Funciona de forma independiente sobre MySQL local.

## Fase 11

La portada usa un logotipo WebP adaptable. Las variantes de 192 y 384 px conservan la transparencia y se generaron a partir del PNG web. Los originales y el logotipo utilizado por PDF y correo siguen disponibles. Leaflet carga cuando un mapa público se acerca a la ventana. El localizador de edición se inicializa al abrir su formulario.

Vite separa el JavaScript común de la entrada privada y carga módulos por los controles presentes. La portada consulta como máximo cuatro materiales en SQL y recupera únicamente las listas de talleres y campañas de los lotes sintéticos. El catálogo conserva las relaciones vigentes y se actualiza con cada petición.

Las páginas públicas tienen títulos, descripciones y metadatos para enlaces compartidos. Las páginas de acceso y el contenido privado indican que se excluyan de los índices. Los resultados de Lighthouse y pruebas se guardan en `storage/app/private/fase-11/`.

### Preparación del servidor de producción

- Sirve Laravel desde `public/` con el servidor web y PHP-FPM equivalentes. Usa el entorno de producción, desactiva la depuración, habilita OPcache y regenera la caché de configuración, rutas y vistas durante el despliegue. Mantén el nombre de host definitivo y las credenciales en la configuración del entorno. [Guía de despliegue de Laravel](https://laravel.com/docs/13.x/deployment)
- Configura Gzip o Brotli en el servidor o proxy para recursos de texto. Verifica `Content-Encoding` y `Vary: Accept-Encoding` contra el servidor real. Evita recomprimir imágenes ya comprimidas y revisa la compresión del HTML que contiene tokens o datos de sesión. El servidor integrado de PHP empleado en local no aporta esta configuración de producción. [Módulo Gzip de Nginx](https://nginx.org/en/docs/http/ngx_http_gzip_module.html)
- Configura `Cache-Control: public, max-age=31536000, immutable` solo para los recursos con huella de Vite bajo `/build/assets/`. Usa revalidación o TTL corto en archivos con nombre estable. Conserva `private, no-store` para paneles, exportaciones y respuestas con datos personales. Evita el almacenamiento compartido de HTML con sesión.
- Activa HSTS solo después de comprobar HTTPS y los certificados con el dominio definitivo. Valida CSP inicialmente en modo de informe antes de imponerla. Comprueba el flujo de Google, las teselas de OpenStreetMap, imágenes, formularios y recursos locales antes de imponer CSP o COOP. [Referencia de HSTS](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Strict-Transport-Security)

## Fase 10K

El nombre del encargado se guarda en la ficha del centro y se puede editar desde el centro asignado. La portada y el catálogo muestran centros activos que reciben cada material según las asociaciones vigentes. Los perfiles de Administración y Acopio conservan sus preferencias individuales de apariencia y accesibilidad.

El tablero muestra los filtros en una barra adaptable y presenta las fechas al elegir un período personalizado. Las evidencias se guardan en `storage/app/private/fase-10k/`.

## Fase 10J

El selector compartido mide el espacio disponible antes de abrir su lista. La paginación conserva los filtros con el cambio de tamaño de página. Los PDF priorizan la tabla de registros, colocan las visualizaciones al final y eligen orientación según el número de columnas.

La ficha de ciudadanos separa identidad, contacto y EcoPuntos según el perfil. Las prendas del vestidor se dibujan en SVG con mangas diferenciadas por especie. Las evidencias de revisión y pruebas se guardan en `storage/app/private/fase-10j/`.

## Fase 10I

La portada presenta el propósito de EcoSuma Móvil, las características del proyecto, el recorrido de reciclaje y las actividades del catálogo. Las imágenes de talleres y campañas se muestran en tarjetas de altura controlada. Las actividades identificadas como sintéticas llevan una etiqueta visible.

El módulo Centros de acopio conserva su directorio, altas y edición. Sus filtros avanzados y la exportación se ofrecen en **Reportes y consultas → Materiales aceptados por centro**. El localizador utiliza Leaflet, geolocalización con permiso del navegador y búsqueda dentro del catálogo de centros.

El directorio de Ciudadanos ofrece sugerencias con teclado y limpieza del campo. El formulario de canje organiza la selección del ciudadano, la elección del beneficio y la confirmación. El vestidor conserva las preferencias guardadas y ofrece miniaturas de accesorios y controles de animación.

Las capturas y registros de verificación de la fase se guardan en `storage/app/private/fase-10i/`. Las pruebas de Laravel usan SQLite en memoria y la suite de concurrencia se ejecuta en MySQL aislado. La aplicación local se consulta en `http://127.0.0.1:8004/`.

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
php artisan db:seed --class=EcoSumaFase8BDemoSeeder
npm.cmd ci
npm.cmd run build
php artisan test
php artisan serve --host=127.0.0.1 --port=8004
```

Usa `key:generate` solo para una instalación nueva. Si Laravel tiene la configuración en caché, ejecuta `php artisan config:clear` antes de preparar la base. `ecosuma:preparar` verifica el entorno, el host, el puerto y la base seleccionada antes de migrar. La opción `--demo` agrega materiales, un centro, un beneficio y tres cuentas ficticias. Los accesos de administración y acopio se guardan en `storage/app/private/ecosuma-demo-access.txt`, excluido de Git y fuera del directorio público. El seeder exige el entorno local y la base dedicada incluso al invocarlo directamente. Ejecútalo una vez por instalación nueva. Trabaja con tablas existentes mediante `ecosuma:preparar` sin `--demo`, que aplica solo las migraciones pendientes.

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

## Rutas y revisión por perfil

| Público | Ruta |
|---|---|
| Inicio del proyecto | `/` |
| Materiales y fichas | `/materiales` y `/materiales/{id}` |
| Centros, horarios, coordenadas y materiales aceptados | `/centros-acopio` y `/centros-acopio/{id}` |
| Búsqueda por coordenadas | `/centros-acopio/cercanos?latitud=20.0833&longitud=-98.3667` |
| Acceso del personal | `/iniciar-sesion` |
| Recuperación de contraseña | `/recuperar-contrasena` |
| Talleres y campañas | `/actividades/talleres` y `/actividades/campanas` |

**Ciudadano.** Consulta la portada y los catálogos públicos. Las cuentas existentes permanecen en MySQL para identificar al beneficiario de entregas y canjes. La web reserva el inicio de sesión para personal ACOPIO de centros activos y ADMINISTRADOR.

**Acopio.** Abre `/panel/acopio`. En `/panel/acopio/reciclajes` busca el nombre del ciudadano, distingue coincidencias por código ECO y colonia, y agrega uno o más materiales. Los tres botones guardan el lote aceptado, pendiente o rechazado. Un lote pendiente conserva el detalle de cada material para su revisión posterior. Configura el catálogo recibido en `/panel/acopio/materiales`, registra ciudadanos en `/gestion/ciudadanos/nuevo` y abre `/panel/acopio/centros` para ver tu sede y las demás. `/panel/acopio/consultas-generales` reúne los listados, movimientos y canjes con una relación verificable con el centro.

**Administrador.** Abre `/panel/administrador` para indicadores y gráficas. Selecciona una barra con clic o teclado para consultar su valor. Las series mensuales muestran hasta seis meses con referencia a la fecha final del filtro. Los módulos `usuarios`, `centros`, `materiales`, `consultas`, `movimientos`, `canjes`, `reportes`, `beneficios`, `talleres` y `campanas` están bajo ese prefijo. Puedes crear cuentas ACOPIO en Usuarios, registrar centros en `/gestion/centros/nuevo`, editar tasas desde Materiales y gestionar actividades y beneficios en `/gestion/programas/{tipo}/{id?}`. Registra canjes a favor de un ciudadano desde Canjes. Exporta el resultado filtrado desde cualquier consulta con el botón PDF. El informe por colonia agrupa por colonia del ciudadano e identifica los registros sin colonia.

**EcoPersonaje.** Los dos perfiles de personal pueden guardar un animal y accesorios en `/mi-ecopersonaje`. Los cambios se guardan en la cuenta de MySQL.

**Reportes 8C.** Abre `/panel/administrador/reportes-y-consultas` y selecciona un tipo de reporte. Cada PDF utiliza el mismo conjunto filtrado que la gráfica y la tabla. `/panel/administrador/reportes` compara colonias de ciudadanos. Las fichas de reciclaje mantienen separados los kg y las piezas. Un filtro de material o estado de entrega se aplica a entregas y excluye las cifras de canjes, que carecen de esas dimensiones. Cuando el informe se restringe a un centro o un material, la población general de la colonia deja de ser comparable con las entregas filtradas.

**Notificaciones.** La campana consulta las novedades cada treinta segundos cuando la pestaña está visible. `/notificaciones` permite filtrar y marcar avisos. Ejecuta `php artisan schedule:work` en una terminal independiente para activar el horario de las 09:00 de Ciudad de México, o `php artisan ecosuma:recordatorios` para ejecutar la revisión de inmediato. Los pendientes se deduplican por centro y día. Los avisos de campaña y taller se deduplican por registro y fecha de actividad.

### Contrato local de eventos

`ecosuma_eventos` conserva una clave idempotente, un tipo, una fecha de registro y un objeto JSON con `version`, `centro_id` opcional y `referencia` con los identificadores internos de la operación cuando corresponda. Las resoluciones incluyen el ciudadano, la entrega y los puntos acreditados. Los canjes incluyen el folio, el ciudadano y los puntos utilizados. Los tipos iniciales cubren entregas, canjes, beneficios, campañas, talleres, cambios de centro y materiales aceptados. Laravel usa el canal `database` para la entrega web. Una futura integración deberá autenticar al consumidor, resolver las identidades remotas y distribuir cada evento solo a sus destinatarios. El transporte móvil y Ktor se integrarán en otra fase.

### Demostración y correo

El seeder de fase 8B exige la cuenta de demostración original y la conexión local dedicada. Puede ejecutarse de nuevo conservando accesos y registros de demostración ya creados. El taller se guarda como borrador hasta contar con un formulario HTTPS de Google Forms.

Configura `APP_URL=http://127.0.0.1:8004` si utilizas el puerto 8004. Para probar correo saliente, establece `MAIL_MAILER=smtp`, el host, puerto, usuario, contraseña y remitente de tu sandbox Mailtrap en el `.env` local. Después ejecuta `php artisan config:clear`. El enlace temporal sirve una sola vez. La pantalla devuelve el mismo mensaje para correos de personal, ciudadanos y direcciones sin cuenta.

## Unidades y migración de datos

La entrega conserva la unidad y la tasa vigentes al registrarla. El peso se guarda en gramos y admite hasta tres decimales al capturar kilogramos. Los materiales por pieza requieren cantidades enteras. Los puntos se acreditan al validar la entrega, con redondeo hacia abajo para peso. Los reportes mantienen columnas distintas para kg y piezas. La gráfica de materiales recibidos cuenta entregas validadas por material.

La migración aditiva de fase 8 clasifica las entregas históricas como kg, dado que se guardaron en gramos, e inicializa las aceptaciones de cada centro activo. Acopio puede habilitar o deshabilitar cada relación. La fase 8B asigna identificadores públicos y folios UUID únicos a registros existentes, conserva su autoría y deja sin colonia los ciudadanos cuyo dato se desconoce. Los nuevos canjes guardan el administrador, el beneficiario y el folio, con el centro vacío.

La migración 8C conserva los UUID y agrega códigos `ECO-000001` mediante una secuencia local y un índice único. Puede haber saltos en la numeración por transacciones rechazadas. También agrega el registro de lotes, el motivo de rechazo y las tablas de eventos y notificaciones.

## Paleta de la interfaz

### Revisión local de la fase 8G

- Los códigos CA-001, CA-002 y siguientes se derivan de la clave autoincremental permanente del centro. El formato conserva los identificadores y las relaciones. Puedes buscar el código en el módulo Centros.
- Acopio puede proponer materiales en /gestion/materiales/nuevo. Un material pendiente queda fuera del registro de entregas. Administración lo habilita desde **Editar EcoPuntos**. Para aceptar electrónicos se requiere autorización explícita en la relación del material con el centro.
- Consulta los materiales faltantes con **php artisan ecosuma:ampliar-catalogo**. Usa **--aplicar** para agregarlos en MySQL local después de la migración aditiva. El comando puede repetirse y conserva los materiales y asociaciones existentes.
- La paginación de los módulos consultables admite 25, 50 y 100 filas, con 50 de forma predeterminada. Los reportes PDF exportan la consulta completa. La lectura de un aviso se registra al abrirlo y se conserva su historial.
- Los dos perfiles usan los mismos componentes de Apariencia, Accesibilidad, Seguridad y vestidor. Cuando un personaje antiguo tiene más de un accesorio de la misma categoría, se muestra el primero guardado por categoría. El JSON original queda intacto hasta el próximo guardado, momento en que se conserva una copia bajo **respaldo_anterior**.

La fase 8F separa el directorio individual de las consultas estadísticas. El listado conserva el término al paginar y permite elegir tamaños de página. Los informes ofrecen períodos rápidos y comparten los filtros con el PDF. Los formularios de programas usan secciones, vista previa de imágenes y selectores de casillas. Acopio tiene un diálogo de selección de materiales y un formulario de entrega en tres pasos. El directorio, los controles y la paginación se reutilizan entre roles.

El tema oscuro usa fondo `#121714`, tarjetas `#202823`, controles `#303B34`, texto `#F1F5F2` y bordes `#59665D`. Restablecer una pestaña de preferencias conserva las demás. Las evidencias locales se guardan en `storage/app/private/fase-8f/`.

La fase 8E agrega **Mi perfil y configuración** en `/mi-perfil`. Cada cuenta guarda tema, escala tipográfica, acento, distribución, estado del menú, contraste, movimiento y presentación de avisos. La recuperación de contraseña y el cambio desde Seguridad son flujos separados. La configuración de sonido requiere una interacción previa con el navegador. Los avisos operativos se mantienen disponibles en el historial.

En `/mi-ecopersonaje` están los doce animales, seis conjuntos editables, fondos y control de movimiento. Los reportes muestran los criterios para cada consulta. Las exportaciones PDF emplean la misma consulta sin el límite de paginación. El panel admite períodos semanales, mensuales, anuales y personalizados con barras y pastel. Los PDF conservan fondo claro.

La marca oficial se conserva en `public/imagenes/logo-ecosuma.png`. La web usa `logo-ecosuma-web.png`, con las mismas proporciones y transparencia. Los PDF usan `logo-ecosuma-pdf.jpg`, derivado del mismo logotipo sobre el color del encabezado para funcionar con Dompdf sin GD. El favicon `mascota-ecosuma.png` contiene únicamente la mascota recortada del archivo oficial.

### Datos sintéticos de fase 8E

Desde la raíz del proyecto, con `APP_ENV=local` y MySQL en loopback apuntando a la base dedicada `ecosuma_laravel`:

```powershell
php artisan ecosuma:preparar
php artisan db:seed --class=EcoSumaFase8ESinteticoSeeder --no-interaction
php artisan ecosuma:verificar-8e
```

El seeder agrega un lote identificable sin reiniciar la base. Las entropías de selección usan una semilla fija y la ventana se ancla al día de la primera ejecución. La segunda ejecución conserva el lote. Las entregas y canjes pasan por los servicios normales, con avisos persistentes y sin correo externo. Los centros, coordenadas y personas del lote son ficticios. Los talleres sin formulario real permanecen como borrador o inactivos. Los PNG y PDF de comprobación están en `storage/app/private/fase-8e`.

La fase 8D separa la navegación pública de la privada mediante Blade. El encabezado del personal permite contraer su menú lateral y acceder a avisos, perfil y cierre de sesión. Las consultas generales permanecen en los dos módulos definidos por rol y la exportación está disponible desde las consultas administrativas y reportes por colonia. Los listados operativos mantienen los controles de gestión.

Mi EcoPersonaje ofrece doce mascotas vectoriales, capas de accesorios, fondo y tono. Las preferencias se guardan en la columna JSON existente. Las ilustraciones originales de esta fase están en `public/ilustraciones` y se sirven desde Laravel. La marca existente es el isotipo de hoja y el nombre definidos en la interfaz. El PDF representa esa misma marca en vector.

Las capturas locales de revisión quedan en `storage/app/private/fase-8d`. Los flujos de recuperación conservan su configuración y el envío por Mailtrap queda pendiente.

| Uso | HEX |
|---|---|
| Fondo beige | `#F7F6EF` |
| Superficies y texto sobre verde | `#FFFFFF` |
| Texto principal | `#18362A` |
| Acción principal | `#174A36` |
| Acciones y barras de gráficas | `#297A54` |
| Pendiente | `#F3CD71` |
| Rechazo | `#A82020` |

El saldo se calcula con los movimientos persistentes. La validación de entregas y el canje usan transacciones y bloqueos de MySQL. Los reintentos con la misma clave de solicitud no crean otra entrega ni otro débito. La sesión se regenera al autenticar, el cierre la invalida y las solicitudes de escritura conservan la protección CSRF. En un despliegue HTTPS, configura `SESSION_SECURE_COOKIE=true`.

## Pruebas automatizadas

`php artisan test` valida la aplicación con SQLite en memoria. `npm run build` comprueba la compilación del frontend.

## Fase 10B

El alta de centros desde Administración registra el centro y su encargado de acopio en una sola transacción. La invitación se envía después de guardar ambos registros. El alta de personal adicional sigue disponible para centros existentes. Desde la ficha del centro se puede reenviar a las cuentas de acopio que aún no han establecido su contraseña, con una espera mínima de un minuto entre solicitudes a la misma cuenta.

La migración `2026_12_03_100000_add_password_pending_to_users.php` agrega una marca a las cuentas nuevas. Las cuentas anteriores conservan su acceso y pueden usar Recuperar contraseña. La numeración N.º de las tablas es independiente de los códigos ECO y CA.

### Comprobación manual con cuentas autorizadas

1. Abre `http://127.0.0.1:8004/iniciar-sesion`. Solicita recuperación para una cuenta de administración y una de acopio que controles. Comprueba el destinatario en Gmail y abre cada enlace en el equipo donde corre Laravel. Usa uno de los enlaces y vuelve a abrirlo. Debe aparecer el aviso institucional sin campos de contraseña.
2. Como administrador, registra un centro y su encargado con una dirección autorizada. Comprueba la bienvenida, el centro asignado y el botón **Establecer mi contraseña**. La aceptación SMTP indicada en el panel no confirma la recepción en la bandeja de entrada.
3. Para probar el reenvío, espera un minuto sin usar el primer enlace y reenvía desde los detalles del centro. Comprueba que el enlace anterior ya no abre el formulario. Usa el nuevo enlace y verifica el acceso al panel de acopio.
4. Abre **Ciudadanos** con ambos perfiles. Comprueba búsqueda y paginación. La administración puede consultar el correo y el historial de EcoPuntos. El perfil de acopio puede registrar ciudadanos y consultar la ficha operativa.
5. Abre la campana sin seleccionar un aviso. El contador debe conservarse. Abre un aviso autorizado y compara el contador con el módulo completo. Comprueba Escape y el cierre al seleccionar fuera del desplegable.
6. En **Mi perfil y configuración**, confirma los avisos de cambio de contraseña, vinculación y desvinculación de Google y cambio de correo con direcciones bajo tu control. Los enlaces vencen en 60 minutos.

Para probar concurrencia y restricciones de MySQL, prepara otra instancia en loopback con la base `ecosuma_laravel_test` y la cuenta `ecosuma_test`, con permisos únicamente sobre esa base. Define en el proceso de PowerShell `ECOSUMA_TEST_MYSQL_PORT`, `ECOSUMA_TEST_MYSQL_DATADIR` con el directorio real de datos y `ECOSUMA_TEST_MYSQL_PASSWORD` desde tu almacén local de secretos. Después ejecuta:

```powershell
php artisan test tests/Integration
```

La suite verifica el puerto, el nombre de la base y el directorio antes de migrar. Genera sus propios datos ficticios y utiliza procesos PHP independientes para verificar bloqueos de InnoDB.

## Correo local y entregabilidad

EcoSuma usa el remitente autorizado de Gmail, mensajes HTML y texto plano, y un único logotipo oficial incrustado. La aceptación SMTP indica que el servidor recibió el mensaje para su procesamiento. La bandeja principal y la carpeta de spam dependen del filtro del destinatario. La clasificación concreta se verifica con una prueba real autorizada.

Con `APP_URL` en `http://127.0.0.1:8004`, los enlaces se abren en el equipo que ejecuta Laravel. El host local carece de una identidad web pública que el destinatario pueda comprobar y no permite anticipar la clasificación de Gmail. El cambio del tamaño del logotipo reduce el peso del mensaje. Por sí solo no garantiza un cambio de clasificación.

## Mapas y navegación de EcoSuma Web

La portada pública presenta EcoSuma Móvil. Las sesiones de administración y acopio autorizadas abren su panel al visitar `/`. Los enlaces de contraseña usan una pantalla independiente, incluso si el navegador mantiene otra sesión.

En **Centros de acopio**, **Usar mi ubicación** pide permiso al navegador y calcula en pantalla el centro más cercano. Para esa acción las coordenadas se procesan en el navegador. La búsqueda manual sigue disponible. La geolocalización requiere HTTPS o un origen local de confianza. Leaflet se sirve con Vite y el mapa base utiliza teselas de OpenStreetMap con atribución. Si las teselas no están disponibles, el listado y los campos manuales siguen funcionando.

Al registrar o editar un centro, la persona autorizada puede seleccionar un punto, arrastrar el marcador o escribir ambas coordenadas. El formulario guarda la ubicación únicamente al confirmar.

## Fase 10G

**Canjes.** El registro operativo conserva el autocompletado, la selección de beneficios, la validación y el historial ordenable. Los criterios de consulta y su PDF están en **Reportes y consultas → Canjes realizados**. Los selectores enriquecidos conservan el valor de los campos HTML y la validación de Laravel.

**Identificadores.** El directorio inicia por código ECO y permite ordenar por nombre o fecha. El historial permite ordenar por fecha o folio. N.º se calcula con la paginación. Una reasignación de ECO o CAN podría invalidar informes emitidos, búsquedas y referencias externas. La opción propuesta es ordenar y numerar la presentación conservando cada identificador. Cualquier serie diferente requeriría un alias separado, una tabla de equivalencias permanente y autorización antes de aplicarse.

**EcoPersonajes.** Los doce animales tienen ajustes para cabeza, rostro, torso, espalda y agarre. El editor conserva las configuraciones existentes, aplica los conjuntos al seleccionarlos y permite previsualizar animaciones sin cambiar las preferencias guardadas. Las acciones de regar y reciclar requieren su objeto. La reducción de movimiento del sistema o del perfil detiene las animaciones.

## Integración con Ktor

Con el entorno de producción, Laravel usa Ktor para el catálogo público y el acceso del personal en el panel operativo. La URL HTTPS de producción tiene un valor predeterminado en config/services.php. Los flujos operativos usan las cuentas e identificadores de PostgreSQL que entrega Ktor. En desarrollo se conserva el modo local de Laravel.

En el panel de administración, crea un borrador de campaña o taller, revisa sus fechas y pulsa Publicar. Para inscripciones de talleres usa un enlace HTTPS de Google Forms. Los beneficios pueden crearse con un costo positivo y stock inicial. Las estadísticas de reciclaje por colonia permiten descargar el mismo informe como PDF.

En el panel de acopio, busca al ciudadano por su ID de Ktor o por nombre. El formulario de entregas muestra los materiales activos del centro autenticado. Tras registrar y confirmar una entrega, el historial y el saldo del ciudadano se consultan en la aplicación móvil.

Las pruebas Laravel simulan las respuestas autenticadas de Ktor. La comprobación de extremo a extremo requiere cuentas autorizadas de ambos roles, un ciudadano de prueba y materiales habilitados en el centro de acopio.

## Flujo de trabajo con Git

- `main` contiene la versión estable.
- `develop` es la rama de integración.
- Las ramas `feature/<nombre>` se abren desde `develop` para el trabajo individual y se integran a través de pull requests.


### Acceso con Google

El acceso tradicional continúa disponible. Google usa el flujo web de Socialite con estado de sesión y PKCE, y solicita los permisos openid y email. Se guarda el identificador de Google, con restricción única, en la cuenta de EcoSuma. La vinculación inicial y la desvinculación requieren la contraseña local actual. El permiso para entrar y el centro asignado se verifican en EcoSuma.

1. Abre Google Cloud Console y selecciona el proyecto de EcoSuma. En **Google Auth Platform**, configura **Branding**, **Audience** y **Data Access**. Si trabajas con una aplicación externa en modo de pruebas, agrega en **Audience** los correos de Google autorizados para probarla.
2. En **Clients**, crea un cliente OAuth de tipo **Aplicación web**. Agrega **http://127.0.0.1:8004/auth/google/callback** a **URI de redireccionamiento autorizados**. Usa la misma dirección exacta en la aplicación.
3. Guarda GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET y GOOGLE_REDIRECT_URI en el archivo .env local. Si Laravel tiene configuración en caché, ejecuta **php artisan config:clear**.
4. Entra con tu contraseña local en **Mi perfil → Seguridad → Cuentas vinculadas**. Confirma la contraseña y elige en Google el mismo correo que tiene la cuenta de EcoSuma.
5. Cierra sesión y selecciona **Continuar con Google** para comprobar el acceso al panel. Prueba con una cuenta de Administración y otra de Acopio asignada a un centro activo.

Referencias oficiales [Google OAuth para aplicaciones web](https://developers.google.com/identity/protocols/oauth2/web-server) y [Laravel Socialite](https://laravel.com/framework/docs/13.x/socialite).

### Revisión de interfaz 8H

El contador inicial de la campana y su actualización utilizan el total persistido de avisos sin leer. El historial completo permanece disponible. Los informes omiten barras de una sola categoría o con valores positivos idénticos y mantienen la tabla y los indicadores. Los dashboards usan líneas para las tendencias mensuales y barras o dona para comparar categorías o estados.
