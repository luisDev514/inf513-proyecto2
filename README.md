# Sistema de Gestión de Auxiliares FICCT-UAGRM

Aplicación web monorepo para administrar convocatorias de auxiliares, postulaciones, expedientes,
evaluaciones, resultados y reportes. El backend es Laravel 12 con API REST y PostgreSQL; la interfaz
es una SPA React 18 y TypeScript servida por Vite. La autenticación SPA usa sesiones y cookies
Laravel Sanctum.

## Requisitos

- Git.
- PHP 8.3 o posterior dentro de la rama 8.x, Composer y la extensión `pdo_pgsql`.
- PostgreSQL local, con permiso para crear el esquema en una base de desarrollo.
- Node.js 24.22.0 y npm.

## Clonar e instalar

Desde una terminal en la carpeta donde desea guardar el proyecto:

```powershell
git clone --branch dev --single-branch https://github.com/luisDev514/inf513-proyecto2.git proyecto2
Set-Location proyecto2
composer run setup
```

`composer run setup` instala las dependencias PHP y npm, crea `.env` desde `.env.example` si aún no
existe, genera `APP_KEY` y crea la compilación inicial. No conecta a PostgreSQL, ejecuta migraciones
ni carga datos.

Edite `.env` y configure PostgreSQL local. Cree primero, mediante pgAdmin o `createdb`, una base de
datos nueva y exclusiva para su desarrollo; no use la base remota de demostración ni una base que
contenga datos que quiera conservar. Como mínimo, revise:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=auxiliares_desarrollo
DB_USERNAME=<usuario_postgres_local>
DB_PASSWORD=<contraseña_local>
MAIL_MAILER=log
```

No comparta ni versione `.env`. Para una instalación manual en un clon nuevo, ejecute estos pasos
en lugar del setup:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
npm ci
npm run build
```

No vuelva a ejecutar `composer run setup` sobre una instalación existente: el comando vuelve a
generar `APP_KEY`.

## Crear el esquema y datos locales

Con la base vacía ya creada y `.env` apuntando a ella:

```powershell
php artisan migrate
php artisan db:seed
```

`migrate` crea las tablas aprobadas. `db:seed` crea los datos base y, solo cuando `APP_ENV=local` o
`testing`, ejecuta el seeder integral idempotente de demostración. Este agrega cuentas ficticias,
roles y privilegios, convocatorias y expedientes; genera también el PDF ficticio en el almacenamiento
local de Laravel. No borra tablas ni registros existentes. No ejecute `migrate:fresh` ni `db:wipe`
salvo que haya confirmado que la base es descartable.

Compruebe la conexión y migraciones si algo falla:

```powershell
php artisan migrate:status
```

## Iniciar la aplicación

Use dos terminales desde la raíz del repositorio. Mantenga ambos procesos activos durante el
desarrollo:

Terminal 1, Laravel:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal 2, Vite con recarga en caliente:

```powershell
npm run dev
```

Abra `http://127.0.0.1:8000/login`. Laravel detecta el marcador `public/spa/hot` de Vite y carga
los módulos TypeScript actuales; los cambios en `.tsx` se reflejan al guardar. Si Vite no está
ejecutándose, Laravel entrega la SPA compilada en `public/spa/`, que solo cambia al ejecutar
`npm run build`. Para desarrollar interfaz, deje `npm run dev` activo.

También puede abrir `http://127.0.0.1:5173/login`; Vite reenvía `/api`, `/login`, `/logout` y
`/sanctum` a Laravel. Use siempre el mismo host (`127.0.0.1` o `localhost`) durante una sesión para
que el navegador envíe las cookies de Sanctum correctamente.

El frontend solicita `/sanctum/csrf-cookie` antes de iniciar sesión. Laravel sirve la SPA bajo el
mismo origen y mantiene separadas las respuestas JSON de `/api/*`.

## Cuentas y escenarios de demostración

Después de ejecutar `php artisan db:seed`, la [Guía de demostración](documentacion/GUIA_DE_DEMOSTRACION.md)
contiene los nombres de usuario, la contraseña local común y los escenarios preparados para CU1–CU8.
Las cuentas y los datos son ficticios y solo deben utilizarse en una base local descartable.

El seeder institucional es independiente: no lo ejecuta `db:seed`. Para preparar una base
institucional aislada, ejecútelo explícitamente con `php artisan db:seed --class=DatosInstitucionalesSeeder`.
No combine ambos seeders en la misma base de demostración salvo que se quieran conservar ambos
conjuntos de datos.

La recuperación de contraseña usa `MAIL_MAILER=log` por defecto. En local, revise
`storage/logs/laravel.log` para encontrar la notificación de prueba. Para enviar correos reales,
configure un transporte de correo en las variables `MAIL_*` del `.env`.

## Pruebas y calidad

Las pruebas de Laravel usan SQLite en memoria según `phpunit.xml`; no requieren la base PostgreSQL de
desarrollo y no deben apuntarse a una base de demostración.

```powershell
php artisan test --compact
npm run typecheck
npm run lint
npm run format:check
composer run format:check
npm run build
```

Para aplicar formato, use `npm run format` para TypeScript/React y `composer run format` para PHP.

## Documentación del proyecto

- [Guía de demostración local](documentacion/GUIA_DE_DEMOSTRACION.md): preparación y recorridos por
  casos de uso.
- [Estado y pendientes](documentacion/ESTADO_Y_PENDIENTES.md): cobertura conocida, verificaciones y
  límites del modelo.
- [Despliegue](documentacion/DESPLIEGUE.md): actualización de una instalación existente y
  configuración de Apache/Nginx.
- `AGENTS.md`: convenciones permanentes para desarrollo y modelos aprobados.
