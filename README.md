# KobraYa ERP

Sistema administrativo desarrollado por Roccocode con Laravel 12 y PHP 8.2+. Incluye ventas, punto de venta, restaurante y comandas, compras, inventario, cuentas bancarias, cierres de caja, cuentas por cobrar/pagar, reportes, usuarios y permisos, suscripciones, tiendas públicas por empresa y preparación de integraciones fiscales y Cashea.

## Alcance de este repositorio

Contiene únicamente el ERP y las tiendas públicas que administra. La página comercial de servicios de Roccocode está separada y no se publica aquí. La ruta principal abre el acceso al ERP; los dominios verificados de clientes conservan su tienda pública.

No contiene credenciales, bases de datos, sesiones, registros, copias de seguridad, comprobantes, imágenes cargadas por clientes ni catálogos privados de demostración. Los directorios de dependencias se reinstalan con los archivos de bloqueo.

## Requisitos

- PHP 8.2+ con ctype, curl, dom, fileinfo, gd, mbstring, openssl, pdo_mysql, tokenizer, xml y zip.
- Composer 2 y MySQL/MariaDB.
- Node.js 20.19+ o 22.12+ y npm.

## Instalación

1. Ejecuta `composer install` y `npm ci`.
2. Copia `.env.example` a `.env` y configura la base de datos, el dominio y el correo.
3. Ejecuta `php artisan key:generate`, `php artisan migrate --seed`, `php artisan storage:link` y `npm run build`.
4. Para crear el administrador inicial, define `ADMIN_NAME`, `ADMIN_EMAIL` y `ADMIN_PASSWORD` antes de ejecutar los seeders. No hay una contraseña predeterminada.
5. En local usa `php artisan serve`; en Plesk apunta la raíz del dominio a `public/`.

Para enlazar la web comercial externa, configura `ROCCOCODE_WEBSITE_URL`. Su contenido se administra en otro proyecto.

## Verificación

`php artisan test`

`npm run build`

Consulta [DEPLOYMENT.md](DEPLOYMENT.md) para Plesk y [docs/SEPARACION_WEB.md](docs/SEPARACION_WEB.md) para el alcance de la separación.
