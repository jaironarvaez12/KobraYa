# Mejoras administrativas: cartera y reservas

Fecha: 2 de noviembre de 2026.

## Entregado

### Antigüedad de saldos

En **Reportes → Antigüedad de cobros / Antigüedad de pagos** se muestran las
deudas pendientes agrupadas por cliente/proveedor y moneda:

- Por vencer o con vencimiento hoy.
- Vencidas entre 1–30, 31–60, 61–90 y más de 90 días.
- Cantidad de documentos, saldo total y total vencido.
- Búsqueda por nombre, filtro de moneda y filtro de vencimiento.
- Paginación de 20 filas; los totales consideran todos los resultados filtrados.
- CSV con todas las filas filtradas, independiente de la página visible.

Las monedas no se suman entre sí. Los saldos corresponden al momento actual:
el reporte no pretende reconstruir el saldo histórico de otra fecha. Los
vencimientos se calculan con el día civil de Venezuela (`America/Caracas`).

### Estados de cuenta

Desde cada fila del reporte se consulta el estado de cuenta del tercero:

- Datos comerciales de la tienda emisora y datos de contacto del tercero.
- Documentos pendientes y pagados, emisión, vencimiento e importe original.
- Importe aplicado (original menos saldo) y saldo actual.
- Resumen pendiente separado por moneda.
- PDF descargable con todos los documentos de la moneda consultada.

El PDF es administrativo y no reemplaza la factura ni certifica un pago.
El importe aplicado incluye pagos anteriores incorporados desde operaciones
existentes, no solamente los abonos registrados en el módulo nuevo de cartera.

### Consulta de vencimientos sin escrituras

Consultar cuentas ya no cambia masivamente su estado en la base de datos.
Los filtros, orden, indicadores y etiquetas de vencimiento se calculan a partir
de saldo y fecha. El servicio de abonos y reversos conserva el estado persistido
al efectuar operaciones. Los reportes no dependen de que previamente alguien
haya visitado el listado de cuentas.

### Protección del inventario reservado

Una venta POS, un traslado o un ajuste a la baja no puede dejar la existencia
por debajo de las reservas web activas y no vencidas del mismo artículo y almacén.
La validación se hace en el servidor, dentro de la transacción y después de
bloquear la existencia. También se bloquean las reservas durante su lectura.

Si la operación falla, se revierte la transacción completa. Las unidades libres
siguen disponibles; las reservas expiradas no bloquean nuevas operaciones aunque
todavía no haya corrido la tarea que cambia su estado a vencida. El permiso
existente de vender sin stock no autoriza consumir reservas vigentes.

El catálogo del POS y la consulta por escáner reciben `stock_actual` físico,
`stock_reservado` y `stock_disponible`. La interfaz utiliza la disponibilidad
para mostrar y limitar los productos. El listado de artículos agrega únicamente
las existencias de almacenes de la tienda actual.

## Seguridad

- Las tres rutas nuevas utilizan autenticación, contexto de tienda, licencia
  vigente y el permiso existente `reportes.ver`. Un permiso de caja por sí solo
  no concede acceso a estos reportes.
- Los datos se filtran por empresa y tienda derivadas de la sesión validada.
- La unión con clientes/proveedores exige que pertenezcan a la misma tienda.
- Los estados de cuenta ajenos devuelven 404, incluido el PDF.
- Se validan parámetros de búsqueda, moneda, tramo y descarga.
- El CSV escapa nombres que puedan interpretarse como fórmulas de hoja de cálculo.
- Se escaparon nombres e imágenes al generar tarjetas y filas del POS.

## Rutas nuevas

| Método | Ruta | Nombre |
|---|---|---|
| GET | `/reportes/cartera/{tipo}` | `reportes.cartera.index` |
| GET | `/reportes/cartera/{tipo}/exportar` | `reportes.cartera.exportar` |
| GET | `/reportes/cartera/{tipo}/tercero/{tercero}` | `reportes.cartera.estado` |

`tipo` acepta `cobrar` o `pagar`. En el estado de cuenta, `pdf=1` descarga el
documento y `moneda=VES` (u otra moneda registrada en cuentas) limita la consulta.

## Archivos

Nuevos:

- `app/Services/ReporteCartera.php`
- `app/Services/ProteccionReservasInventario.php`
- `app/Http/Controllers/ReportesCarteraController.php`
- `resources/views/Reportes/cartera/index.blade.php`
- `resources/views/Reportes/cartera/estado.blade.php`
- `resources/views/Reportes/cartera/documentos.blade.php`
- `resources/views/Reportes/cartera/resumen.blade.php`
- `resources/views/Reportes/cartera/pdf.blade.php`
- `tests/Feature/ReportesCarteraTest.php`
- Este documento.

Modificados:

- `app/Http/Controllers/CarteraController.php`
- `app/Http/Controllers/PuntoVentaController.php`
- `app/Http/Controllers/InventarioOperacionesController.php`
- `app/Http/Middleware/EnsurePermisoOperativo.php`
- `app/Models/CuentaCobrar.php`
- `app/Models/CuentaPagar.php`
- `app/Models/ArticulosModel.php`
- `app/Models/Stock_AlmacenesModel.php`
- `app/Services/GestionCartera.php`
- `public/assets/js/PuntoVenta.js`
- `resources/views/Cartera/index.blade.php`
- `resources/views/menus/menulat.blade.php`
- `routes/web.php`
- `tests/Feature/StorefrontTest.php`

## Base de datos y despliegue

No hay migraciones nuevas ni conversiones de datos. No se modificaron
credenciales, usuarios, licencias, registros comerciales ni configuración de
alojamiento para instalar esta mejora. Los archivos se aplican a la instalación
actual de Laravel y reutilizan Bootstrap, el tema Roccocode y DomPDF existentes.

## Validación

- Suite previa: 64 pruebas, 397 aserciones.
- Suite después de los cambios: 73 pruebas, 498 aserciones, todas correctas.
- Pruebas con SQLite en memoria, sin reiniciar ni vaciar la base del negocio.
- Límites exactos de los tramos, documentos pagados y monedas separadas.
- Totales con más resultados que la página y exportación completa.
- Cambios por abonos y reversos; generación real de un PDF.
- Protección por tienda, permisos y vencimiento de licencia, también en descargas.
- Validación de filtros y neutralización de fórmulas en CSV.
- Cambio de día de Venezuela cuando UTC ya se encuentra en el día siguiente.
- Rechazo y reversión completa de ventas que consumirían reservas.
- Traslado de unidades libres y posterior confirmación del pedido web.
- Las consultas del catálogo y escáner muestran la disponibilidad reservada.
- Verificación de sintaxis PHP y JavaScript.
- Consultas de antigüedad, resumen y paginación verificadas en la conexión MySQL
  de la instalación local mediante lecturas, sin modificar datos.

No se ha realizado una prueba manual de todas las pantallas en móvil/escritorio
ni una prueba de carga concurrente en MariaDB. Las pruebas con SQLite no
demuestran el comportamiento de bloqueo bajo concurrencia real.

## Siguientes bloques propuestos

Esta entrega amplía el control administrativo; no acredita equivalencia total
con una edición concreta de SAINT. Quedan para entregas separadas, con revisión
del código y pruebas específicas:

1. Devoluciones de venta/compra con movimientos inversos y aplicación financiera.
2. Políticas de crédito del cliente y autorizaciones de descuentos/anulaciones.
3. Mínimos de inventario y sugerencias de reposición por almacén.
4. Tesorería bancaria y conciliación de movimientos.
5. Integraciones fiscales con proveedores reales y validación de sus contratos.
6. Asistentes de importación y conciliación para migrar datos de otros sistemas.

La conversación sobre instalación local, nube y acceso remoto queda pendiente;
estos cambios no introducen una arquitectura nueva de despliegue.
