# Despliegue remoto

Guía para actualizar una instalación existente. No reemplaza `.env`, no elimina datos ni vuelve a preparar los datos de demostración.

## Actualización y preparación

Ejecutar desde la raíz del repositorio ya clonado. Sustituir la ruta por la ruta existente de la instalación:

```bash
cd /var/www/sistema-auxiliaturas
git status --short
git pull --ff-only origin main
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci --include=dev
npm run build
```

`npm ci` instala también las dependencias de desarrollo necesarias para Vite y Tailwind. El build escribe la SPA en `public/spa/` y sus recursos en `public/spa/assets/`.

Para Tecnoweb, compilar con el prefijo público de la aplicación:

```bash
VITE_APP_BASE_PATH=/inf513/grupo09sc/proyecto2 npm run build
```

Ese valor configura el `basename` de React Router, antepone el prefijo al cliente Axios y a los enlaces de descarga, y publica los assets bajo `/inf513/grupo09sc/proyecto2/spa/`. Sin valor, localhost y las instalaciones convencionales mantienen sus rutas en `/`.

Conservar el `.env` remoto existente. Verificar manualmente que mantenga `APP_ENV=production`, `APP_DEBUG=false`, el `APP_URL` HTTPS correcto, `DB_CONNECTION=pgsql` y las credenciales actuales de PostgreSQL. No pegar credenciales en comandos ni en Git. Para Sanctum, configurar `SANCTUM_STATEFUL_DOMAINS` con el host de la aplicación (sin esquema ni ruta) y `CORS_ALLOWED_ORIGINS` con su origen HTTPS exacto. Como frontend y API comparten origen, dejar `SESSION_DOMAIN` vacío para cookie host-only; establecer `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true` y `SESSION_SAME_SITE=lax`.

Si `APP_KEY` está vacío en una instalación nueva, ejecutar `php artisan key:generate` una sola vez. No regenerar una clave existente.

```bash
php artisan optimize:clear
php artisan migrate:status
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
test -f public/spa/index.html && test -f public/spa/.vite/manifest.json
php artisan migrate:status
```

`migrate --force` aplica solo migraciones pendientes; no ejecutar `migrate:fresh`, `db:wipe` ni seeders sobre la instalación preparada. `db:show` verifica la conexión con la configuración cargada por Laravel. Si `route:cache` informa que una ruta no se puede serializar, detenerse y comunicar el error; no omitirlo silenciosamente.

Dar al usuario del servicio web permisos de escritura únicamente en los directorios de Laravel requeridos (ajustar usuario y grupo a la distribución):

```bash
sudo chown -R <usuario-despliegue>:<grupo-web> storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 775 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 664 {} \;
```

Los documentos de expedientes usan el disco privado de Laravel (`storage/app/private`) y se descargan mediante endpoints autorizados. No crear un enlace público a ese directorio. La base de datos no transfiere los archivos: para el PDF ficticio del escenario de demostración, copiarlo por un canal seguro al mismo path relativo registrado en la base de datos; no exponerlo bajo `public/`.

## Servidor web y rutas SPA

La configuración convencional apunta el `DocumentRoot`/`root` al directorio `public` de Laravel. En Tecnoweb, donde se accede al checkout por un subdirectorio y se conserva la raíz del proyecto como document root, el `.htaccess` raíz reescribe hacia `public/`. En ambos casos `routes/web.php` entrega `public/spa/index.html` para rutas React y excluye API, Sanctum, almacenamiento y archivos con extensión. Mantener el fallback en Laravel, nunca reescribir `/api/*` directamente al HTML de React. Los assets usan `/spa/` en raíz o `/<VITE_APP_BASE_PATH>/spa/` con subdirectorio.

### Apache

Habilitar `mod_rewrite` y permitir `.htaccess` (`AllowOverride All`) para el directorio `public`. Usar un VirtualHost de esta forma, ajustando dominio y rutas:

```apache
DocumentRoot /var/www/sistema-auxiliaturas/public
<Directory /var/www/sistema-auxiliaturas/public>
    AllowOverride All
    Require all granted
</Directory>
```

El `public/.htaccess` existente envía las rutas no correspondientes a archivos/directorios a `index.php`, preservando el manejo de API y del fallback SPA de Laravel.

Para Tecnoweb, donde la raíz del checkout es el document root, el `.htaccess` de la raíz reescribe las solicitudes hacia `public/`. La normalización condicional en `public/index.php` solo ajusta `SCRIPT_NAME` y `PHP_SELF` si Apache les incluye `/public/index.php`; no altera localhost ni instalaciones cuyo document root ya es `public/`.

### Actualizar Tecnoweb conservando correcciones manuales

Respaldar fuera del checkout el `.htaccess` raíz manual y `public/index.php`. Luego retirar únicamente esas rutas del working tree con un stash limitado para que Git no sobrescriba el archivo no rastreado ni el PHP modificado localmente:

```bash
cd /ruta/actual/inf513/grupo09sc/proyecto2
mkdir -p ../respaldo-tecnoweb
cp -a .htaccess ../respaldo-tecnoweb/htaccess-raiz.manual
cp -a public/index.php ../respaldo-tecnoweb/index.php.manual
git stash push -u -m "respaldo Tecnoweb antes de actualizar" -- .htaccess public/index.php
git pull --ff-only origin main
```

La revisión recibida ya incluye ambas correcciones. Comparar las copias con los archivos actualizados y conservar el respaldo externo hasta validar la SPA; no copiar encima las versiones manuales antiguas. El stash queda como respaldo adicional. Después ejecutar `VITE_APP_BASE_PATH=/inf513/grupo09sc/proyecto2 npm run build`. No reinicializar ni volver a sembrar la base preparada.

### Nginx + PHP-FPM

Integrar estas ubicaciones en el server HTTPS existente, cambiando dominio, raíz y socket PHP-FPM según el servidor:

```nginx
root /var/www/sistema-auxiliaturas/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_pass unix:/run/php/php8.3-fpm.sock;
}

location ~ /\.(?!well-known).* {
    deny all;
}
```

No configurar un `try_files` que sirva el HTML de React directamente: Laravel debe resolver las rutas frontend y mantener las respuestas JSON de API, autenticación y descargas privadas.

Tras validar la configuración del servidor, recargar el servicio correspondiente (por ejemplo `sudo systemctl reload apache2` o `sudo systemctl reload nginx`) y PHP-FPM si aplica.

## Comprobación temporal

Para una comprobación aislada, desde el servidor y vinculando solo a loopback:

```bash
php artisan serve --host=127.0.0.1 --port=8080
```

Abrir mediante un túnel SSH local o una conexión local al servidor y detener el proceso con `Ctrl+C`. No usar `artisan serve` ni `npm run dev` como servidores de producción.

Comprobar en el navegador una ruta SPA directa y su recarga, el inicio/cierre de sesión, una petición `/api/*`, y una descarga autorizada de expediente. Revisar `storage/logs/laravel.log` y los logs del servidor si falla alguna comprobación.
