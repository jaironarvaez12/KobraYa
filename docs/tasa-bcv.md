# Tasa oficial USD/VES

Cada tienda nueva y existente tiene VES y USD activos. La migración conserva la moneda principal activa que ya tuviera la tienda. El BCV es la fuente del tipo de cambio entre dólares y bolívares; las tasas de monedas adicionales se gestionan por separado.

En **Configuración → Monedas y tasas** cualquier usuario de la tienda puede ver la cotización, su fecha valor y el historial. Cuando no hay publicación guardada para la fecha seleccionada, se muestra la última disponible anterior y se indica su fecha valor. El historial empieza con la primera sincronización; no se atribuyen tasas retroactivas a operaciones anteriores.

Las ventas, compras, órdenes de compra, pedidos web y facturas guardan la moneda de la operación y, si se conoce, la tasa BCV con su fecha valor. Las facturas vinculadas heredan los datos de origen; si se consolidan operaciones con distintas tasas no se asigna una tasa única. Una cotización publicada para una fecha futura queda en el historial y se aplica al llegar ese día en Caracas.

Los precios al detal, al mayor y los costos se editan en la moneda base del catálogo. Inventario muestra primero el precio en la moneda principal de la sucursal y debajo su equivalente, si se dispone de una tasa. Cambiar la principal no reescribe los precios almacenados. En caja se usa el equivalente en la moneda principal y en la web se usa la moneda que ya tiene configurada la tienda. Los importes y monedas registrados en documentos anteriores no se reescriben.

La migración de precios conserva como moneda base la del escaparate activo si ya tenía productos publicados; para los demás catálogos conserva la moneda principal anterior. Una sucursal sin productos puede elegir su moneda base cambiando la principal antes de cargar el catálogo.

## Configuración del servidor

1. Aplicar las migraciones del proyecto.
2. Ejecutar `php artisan bcv:sincronizar` y comprobar que informa la fecha valor y la cotización.
3. En producción, configurar una tarea que ejecute `php artisan schedule:run` cada minuto desde el proyecto. Laravel consulta el BCV cada 15 minutos. Si no se va a usar el planificador general, ejecutar `php artisan bcv:sincronizar` cada 15 minutos en su lugar.
4. Mantener la salida HTTPS al [Banco Central de Venezuela](https://www.bcv.org.ve/) y los certificados del servidor al día. Si la instalación necesita un paquete específico de CA, se puede instalar en `storage/app/bcv-ca-bundle.pem`. El archivo debe venir de una fuente confiable y quedarse fuera del directorio público y del repositorio.

Si falla la consulta, el comando devuelve un error y conserva el historial. Se mantiene la última cotización aplicable guardada hasta que se verifique otra. La consulta no se ejecuta al registrar una venta o una compra, por lo que una falla del BCV no detiene la operación.
