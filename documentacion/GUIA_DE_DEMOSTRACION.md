# Guía de demostración local

Esta guía prepara una instalación desde un clon nuevo y recorre los datos ficticios de CU1–CU8.
Para una instalación existente, no repita migraciones ni vuelva a sembrar sin revisar antes su base.

## Requisitos previos

Instale Git, PHP 8.3 con `pdo_pgsql`, Composer, PostgreSQL, Node.js 24.22.0 y npm. La guía general
de clonación, arquitectura y comandos está en el [README](../README.md).

## Clonar y preparar el entorno

```powershell
git clone --branch dev --single-branch https://github.com/luisDev514/inf513-proyecto2.git proyecto2
Set-Location proyecto2
composer run setup
```

El setup instala Composer/npm, crea `.env`, genera `APP_KEY` y compila la SPA. No migra ni conecta a
la base de datos.

Cree mediante pgAdmin o `createdb` una **base PostgreSQL local, nueva y exclusiva para desarrollo**.
Edite `.env` con sus datos; no reutilice la base remota de demostración ni versione credenciales:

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

Desde la raíz del proyecto, cree el esquema y los escenarios:

```powershell
php artisan migrate
php artisan db:seed
```

`db:seed` es idempotente: agrega o completa las filas reservadas para demostración y crea el PDF
ficticio en `storage/app/private/demo/expediente.pdf`. No elimina datos existentes. `DatabaseSeeder`
solo invoca los escenarios cuando `APP_ENV=local` o `testing`; revise `APP_ENV` y `DB_DATABASE`
antes de ejecutarlo. No use `migrate:fresh` ni `db:wipe` en una base que quiera conservar.

Esta guía corresponde exclusivamente a `DatosDemostracionSeeder`. El seeder institucional es
independiente y no se ejecuta con `db:seed`; sus datos no forman parte de estas cuentas ni recorridos.

## Iniciar y entrar al sistema

Abra dos terminales en la raíz del repo. Mantenga ambos procesos activos para recibir cambios de
frontend sin recompilar:

Terminal 1:

```powershell
$env:XDEBUG_MODE = 'off'
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal 2:

```powershell
npm run dev
```

Abra `http://127.0.0.1:8000/login`. Con Vite activo, Laravel sirve los módulos fuente y HMR refleja
los cambios al guardar. Si se detiene Vite, Laravel utiliza la última compilación de
`public/spa/`; ejecute `npm run build` para actualizarla. También se puede usar `http://127.0.0.1:5173/login`,
que reenvía las rutas API a Laravel. Mantenga el mismo hostname durante la sesión por las cookies de
Sanctum.

Para depurar paso a paso, quite `XDEBUG_MODE=off` y configure el IDE para escuchar en el puerto 9003. Xdebug está configurado en algunos entornos locales para intentar conectarse en cada petición;
si el IDE no escucha, esa espera se suma a las llamadas. El servidor de desarrollo de PHP también
atiende solicitudes de forma secuencial en Windows, por lo que conviene evitar llamadas duplicadas.
La interfaz comparte las peticiones simultáneas de permisos y del contador para reducir esa cola.

El formulario de inicio de sesión solicita **nombre de usuario** y contraseña. Todas las cuentas de
la tabla son ficticias y comparten la contraseña local `DemoLocal2026!`:

| Nombre de usuario  | Correo de acceso                | Rol                                                                   |
| ------------------ | ------------------------------- | --------------------------------------------------------------------- |
| `demo-admin`       | `admin.demo@example.test`       | Administrador de demostración; privilegios administrativos explícitos |
| `demo-decano`      | `decano.demo@example.test`      | Seguimiento, auditoría y reportes                                     |
| `demo-vicedecano`  | `vicedecano.demo@example.test`  | Gestión administrativa del proceso                                    |
| `demo-asistente`   | `asistente.demo@example.test`  | Revisión de requisitos y registro de méritos |
| `demo-evaluador`   | `evaluador.demo@example.test`   | Docente evaluador                                                     |
| `demo-postulante`  | `postulante.demo@example.test`  | Postulante                                                            |
| `demo-postulante2` | `postulante2.demo@example.test` | Postulante                                                            |
| `demo-postulante3` | `postulante3.demo@example.test` | Postulante                                                            |

Estas credenciales no deben usarse fuera del entorno local. Los postulantes y el evaluador ven solo
las opciones habilitadas para sus privilegios; el menú no sustituye la autorización del backend.
La matriz del administrador está en **Administración → Roles y privilegios**.

## Recorridos de demostración

- **CU1 — Usuarios:** en **Administración → Docentes**, registrar o editar un docente; después,
  crear una cuenta institucional desde **Usuarios → Nuevo usuario**. La recuperación de contraseña
  está enlazada desde login; con `MAIL_MAILER=log`, el mensaje de prueba queda en
  `storage/logs/laravel.log`.
- **CU2 — Parámetros:** registrar carreras con código opcional, revisar carreras y materias, aulas, turnos, tipos de laboratorio, áreas,
  tipos documentales, requisitos y ofertas. Las convocatorias 901–903 muestran estados diferentes.
- **CU3 — Postulaciones:** entrar como `demo-postulante`; en **Postulaciones → Ofertas disponibles**,
  consultar ofertas abiertas y revisar postulaciones y documentos propios.
- **CU4 — Requisitos:** entrar como `demo-asistente`; revisar una postulación observada con plazo
  vigente, otra rechazada y postulaciones pendientes.
- **CU5 — Méritos y evaluaciones:** entrar como `demo-asistente` para consultar méritos y
  asignaciones; como `demo-evaluador`, consultar sus evaluaciones. Las postulaciones de la
  convocatoria abierta empiezan pendientes de habilitación, así que el backend no las deja calificar
  hasta que el responsable complete CU4. La demo histórica 903 ya tiene sus evaluaciones registradas.
- **CU6 — Resultados y plazas:** la convocatoria histórica 903 incluye un empate sin resolución
  automática, una designación y plazas vacantes.
- **CU7 — Seguimiento y auditoría:** entrar como `demo-decano` para consultar el avance del proceso,
  auditorías y responsables registrados.
- **CU8 — Reportes:** como `demo-decano`, abrir **Control y seguimiento → Reportes y estadísticas**
  y filtrar por convocatoria u oferta.

Los datos relativos a fechas se regeneran con `now()` al sembrar. La convocatoria 901 es publicada y
abierta; la 902 está en evaluación y conserva un plazo de subsanación vigente; la 903 es histórica y
finalizada.

## Datos incluidos y límites

El seeder prepara 7 cuentas, 1 docente, 3 postulantes, 3 convocatorias, 5 ofertas, 8 postulaciones,
13 documentos, 5 evaluaciones, 4 auditorías y 1 designación. Repetir `db:seed` mantiene estables las
filas demo. Los PDF no contienen información personal; los escenarios y usuarios son ficticios.

V11 no define una entidad de laboratorio independiente ni filas persistidas de ranking. La
resolución de empates permanece manual y externa. El mailer local no envía correo real. Para usar un
transporte real configure `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`,
`MAIL_ENCRYPTION` y `MAIL_FROM_ADDRESS` en `.env`.
