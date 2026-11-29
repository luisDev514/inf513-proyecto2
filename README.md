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

`.env.example` configura PostgreSQL como conexión predeterminada. Cree una base vacía y configure
`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env` usando las credenciales
locales de su entorno. No se incluyen credenciales en el repositorio.

No se incluyen migraciones en esta fase. Las migraciones se incorporarán después de revisar el
modelo físico aprobado V7. El driver de PostgreSQL de PHP (`pdo_pgsql`) debe estar habilitado para
que Laravel abra conexiones; el proyecto no modifica la instalación de PHP del desarrollador.

## Ejecución

Inicie Laravel en una terminal:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Para trabajar con recarga en caliente, inicie Vite en otra terminal:

```powershell
npm run dev
```

Abra `http://127.0.0.1:8000`. Laravel sirve la SPA desde la raíz y Vite entrega los módulos durante
el desarrollo. Para servir la compilación, detenga Vite y ejecute `npm run build`; Laravel usará
`public/spa/index.html` y los recursos de `public/spa/assets/`.

## API y autenticación

- La API se define en `routes/api.php` y usa el prefijo `/api`.
- `GET /api/user` está protegido con `auth:sanctum` y responde 401 cuando no hay sesión.
- `GET /sanctum/csrf-cookie` prepara la cookie CSRF.
- El cliente Axios central se encuentra en `resources/js/services/api.ts`. Envía cookies y XSRF,
  acepta JSON y normaliza errores 401, 403, 419, 422 y 500.
- Sanctum usa el guard `web`, middleware stateful y cookies de sesión `HttpOnly`. En desarrollo las
  cookies usan `SameSite=Lax`; en producción HTTPS se debe definir `SESSION_SECURE_COOKIE=true`.

No se agrega una ruta de inicio de sesión ni una tabla de tokens en esta etapa. El endpoint de login
se implementará junto con CU1 y el modelo aprobado de usuarios; la autenticación SPA de Sanctum usa
sesiones y cookies, no tokens Bearer.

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
