# Sistema de Gestión de Auxiliares FICCT-UAGRM

Base técnica monorepo para Laravel 12, PostgreSQL y una SPA independiente con React 18 y TypeScript.
Esta fase prepara la infraestructura; no implementa casos de uso ni el modelo de datos aprobado.

## Requisitos

- PHP 8.3 o superior dentro de la rama 8.x, con Composer.
- Extensión `pdo_pgsql` de PHP para conectar con PostgreSQL.
- PostgreSQL.
- Node.js 24.22.0 y npm.
- Git.

## Instalación local

Desde la raíz del repositorio, ejecute:

```powershell
composer run setup
```

El comando instala dependencias, crea `.env` a partir de `.env.example`, genera `APP_KEY`, instala
las dependencias npm y compila la SPA. No ejecuta migraciones.

Si prefiere ejecutar los pasos por separado:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm ci
npm run build
```

## PostgreSQL

Configure `.env` con una base PostgreSQL vac?a y credenciales con permiso para crear tablas,
restricciones e identidades. La migraci?n Laravel crea el esquema completo desde cero; no importe
el DDL de EA12 ni prepare tablas manualmente.

```powershell
php artisan migrate
php artisan db:seed
```

`DatabaseSeeder` agrega el rol fijo `Postulante`, requerido por el registro de CU1. No crea roles
institucionales, usuarios ni privilegios. Para revertir el lote de esquema:

```powershell
php artisan migrate:rollback --step=1
```

El rollback elimina las tablas creadas por esa migraci?n. Ejec?telo ?nicamente en una base de
desarrollo o en una operaci?n de mantenimiento aprobada; no borre datos que deban conservarse.

## Ejecución

Inicie Laravel en una terminal:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Para trabajar con recarga en caliente, inicie Vite en otra terminal:

```powershell
npm run dev
```

Abra `http://127.0.0.1:5173`. Vite entrega la SPA en la raíz y en las rutas de React; reenvía
`/api`, `/login`, `/logout` y `/sanctum` a Laravel en el puerto 8000. El navegador envía Axios al
mismo origen de la SPA y no realiza llamadas API cruzadas. Sanctum reconoce ambos puertos como
dominios stateful; las cookies de sesión son host-only y pueden compartirse entre esos puertos.
`CORS_ALLOWED_ORIGINS` enumera los orígenes locales permitidos, sin comodines, para las respuestas
que requieran CORS. El flujo obtiene `/sanctum/csrf-cookie` antes de iniciar o cerrar sesión.

Para servir la compilación, detenga Vite y ejecute `npm run build`; Laravel usará
`public/spa/index.html` y los recursos de `public/spa/assets/`.

## API y autenticación

- La API se define en `routes/api.php` y usa el prefijo `/api`.
- `GET /api/user` está protegido con `auth:sanctum` y responde 401 cuando no hay sesión.
- `GET /sanctum/csrf-cookie` prepara la cookie CSRF.
- El cliente Axios central se encuentra en `resources/js/services/api.ts`. Envía cookies y XSRF,
  acepta JSON y normaliza errores 401, 403, 419, 422 y 500.
- Sanctum usa el guard `web`, middleware stateful y cookies de sesión `HttpOnly`. En desarrollo las
  cookies usan `SameSite=Lax`; en producción HTTPS se debe definir `SESSION_SECURE_COOKIE=true`.

- `POST /api/register` crea la solicitud de cuenta del postulante en estado `Pendiente`, sin aceptar
  el rol ni el estado desde el navegador.
- `POST /login` y `POST /logout` administran la sesión Sanctum con guard `web`; las cuentas solo
  pueden iniciar sesión cuando están en estado `Habilitado`.
- `GET /api/user` está protegido con `auth:sanctum` y responde 401 sin sesión.
- Vite reenvía `/api`, `/login`, `/logout` y `/sanctum` a Laravel durante el desarrollo.
- `GET /sanctum/csrf-cookie` prepara la cookie CSRF antes del inicio y cierre de sesión.
- El cliente Axios central está en `resources/js/services/api.ts`; envía cookies y XSRF y normaliza
  errores 401, 403, 419, 422 y 500.
- Las cookies de sesión son `HttpOnly`, usan `SameSite=Lax` por defecto y se marcan `Secure` en
  producción.

### Acceso local de pruebas

Para preparar un usuario ya existente para verificar las pantallas administrativas, ejecute el
comando siguiente en un entorno `APP_ENV=local`:

```powershell
php artisan local:preparar-acceso-pruebas correo-del-usuario@ejemplo.test
```

El comando muestra los cambios previstos y pide confirmación antes de aplicarlos. Crea o reutiliza
un rol local exclusivo para esa cuenta y asigna privilegios Allow necesarios para CU1 y los flujos
actuales de CU2. No cambia contraseñas ni estado de cuenta, no modifica roles de otras cuentas y
rechaza cuentas que no estén Habilitadas. No se ejecuta fuera de `APP_ENV=local`.

La validación, habilitación o descarte de solicitudes y el registro administrativo de usuarios
institucionales permanecen pendientes: las fuentes no determinan el perfil autorizado. Tampoco se
implementa recuperación de contraseña porque el procedimiento no está definido.

## Compilación, pruebas y calidad

```powershell
npm run build
npm run typecheck
npm run lint
npm run format:check
composer run format:check
php artisan test
```

Para aplicar formato:

```powershell
npm run format
composer run format
```

Prettier formatea TypeScript, TSX, CSS, HTML, configuraciones y este README. ESLint analiza TypeScript
y React. Laravel Pint aplica el preset Laravel a PHP. TypeScript utiliza `strict: true`.

## Estructura de la SPA

- HTML de entrada: `resources/spa/index.html`.
- Código React y TypeScript: `resources/js/`.
- Salida Vite: `public/spa/`.
- Recursos compilados: `public/spa/assets/`.
- Navegación: React Router con `BrowserRouter`.

El fallback web excluye `/api/*`, `/sanctum/*`, `/spa/*`, rutas de salud y solicitudes que parecen
recursos estáticos. Los errores de API, incluso rutas inexistentes solicitadas como HTML, se
serializan como JSON 404.
