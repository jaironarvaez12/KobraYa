# Despliegue de KobraYa ERP en Plesk

Roccocode se ofrece como un servicio alojado en línea. Cada cliente entra por
HTTPS desde su navegador y opera en las tiendas que tiene asignadas. La aplicación,
la base de datos y los respaldos se gestionan en la infraestructura del servicio.

## Configuración del dominio

- La raíz de documentos debe apuntar a `public/`, nunca a la raíz del proyecto.
- PHP debe ejecutarse mediante PHP-FPM 8.2 o superior.
- `storage/` y `bootstrap/cache/` deben ser escribibles por el usuario de PHP.
- Node.js debe ser 20.19+ o 22.12+ si el servidor compila los recursos.

## Variables obligatorias

El archivo `.env` se crea directamente en el servidor y no se versiona. Como mínimo:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://erp.example.com
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

SESSION_SECURE_COOKIE=true

SAAS_DISPLAY_TIMEZONE=America/Caracas
SAAS_DEFAULT_TRIAL_DAYS=15
SAAS_SUPPORT_EMAIL=
SAAS_SUPPORT_PHONE=
```

`APP_KEY` debe conservarse entre despliegues. Si es una instalación nueva, se genera
una sola vez con `php artisan key:generate`.

Las credenciales opcionales de Domox se configuran con `DOMOX_API_URL` y
`DOMOX_API_TOKEN`. El usuario administrador inicial solo se crea cuando se definen
`ADMIN_NAME`, `ADMIN_EMAIL` y `ADMIN_PASSWORD` y se ejecuta el seeder.

## Correo de registro

En el servidor, configura en .env el transporte SMTP con MAIL_MAILER=smtp,
MAIL_HOST, MAIL_PORT, MAIL_USERNAME y MAIL_PASSWORD. Usa el esquema indicado
por el proveedor en MAIL_SCHEME y una dirección remitente autorizada en
MAIL_FROM_ADDRESS. El enlace del correo usa el dominio de APP_URL.

Después de actualizar esas variables, ejecuta php artisan config:cache y registra
una empresa de prueba con un buzón propio para comprobar la entrega. El
transporte log del entorno local guarda el correo en el registro de Laravel.

## Comandos de despliegue

Ejecutar desde la raíz del proyecto, con el binario PHP configurado por Plesk:

```bash
php artisan down --retry=30
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
npm ci
npm run build
php artisan optimize:clear
php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force
php artisan storage:link
php artisan optimize
php artisan up
```

Antes de `migrate --force`, crear una copia de seguridad de la base de datos. Nunca
usar `migrate:fresh` en producción.

Si el despliegue falla después de activar mantenimiento, ejecutar `php artisan up`
tras corregir el error. Reiniciar PHP-FPM desde Plesk para vaciar OPcache cuando el
proveedor no lo haga automáticamente.

## Comprobación posterior

```text
GET /up       -> 200
GET /login    -> 200
GET /         -> 302 hacia /login para un visitante
```

Comprobar además el inicio de sesión, la selección de tienda y una operación de
lectura en inventario antes de dar por cerrado el despliegue.

## Separación de la web comercial

Este repositorio contiene KobraYa ERP y las tiendas públicas de sus clientes. La web comercial de Roccocode se despliega por separado. El enlace opcional de acceso se configura con `ROCCOCODE_WEBSITE_URL`. No incluyas archivos de clientes en el repositorio.
