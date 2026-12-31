# Análisis técnico inicial de RoccoCode

Fecha del análisis: 14 de septiembre de 2026.

## Alcance revisado

- 30 controladores (6.828 líneas).
- 33 modelos (2.369 líneas).
- 32 Form Requests (1.276 líneas).
- 125 vistas Blade (20.453 líneas).
- 245 rutas: 147 GET, 45 POST, 26 PUT/PATCH y 27 DELETE.
- 61 migraciones aplicadas y sin pendientes.
- 3 pruebas automatizadas con 4 aserciones.

## Lo que ya está bien encaminado

- La aplicación ya cubre áreas administrativas reales: empresas, tiendas, usuarios, roles, inventario, compras, ventas, presupuestos, albaranes, facturas, cajas y reportes.
- Existe separación básica entre controladores, modelos, validaciones y vistas.
- Las operaciones principales de compras, ventas, facturación, inventario y cajas utilizan transacciones de base de datos en varios puntos críticos.
- El concepto multitienda ya forma parte del diseño y se conserva en la sesión mediante `tienda_actual`.
- Se utiliza Spatie Permission y ya existen pantallas para roles y permisos.
- La interfaz conserva un lenguaje visual consistente basado en WowDash y Bootstrap.

## Riesgos prioritarios antes de ampliar el sistema

### 1. Aislamiento multitienda

El `id_tienda` se filtra manualmente en muchos controladores y modelos. Esto permite olvidos difíciles de detectar. En `ArticulosModel`, por ejemplo, existen consultas donde el filtro por tienda quedó comentado. También hay consultas de detalle que buscan únicamente por el identificador global del registro.

Acción recomendada: crear un contexto único de tienda actual y aplicar scopes/policies reutilizables. Cada lectura, edición, impresión o anulación debe validar que el registro pertenece a una tienda asignada al usuario.

### 2. Autorización por rol y permiso

Las rutas privadas verifican autenticación y tienda, pero no aplican permisos por módulo. La mayoría de los Form Requests retornan `true` en `authorize()`, aunque los roles y permisos ya existen.

Acción recomendada: definir permisos por acción (`ver`, `crear`, `editar`, `anular`, `facturar`, `reportar`) y aplicarlos en rutas, policies y menú. La seguridad no debe depender de que una opción esté oculta en la interfaz.

### 3. Identificadores calculados con `max(id) + 1`

Este patrón se repite en empresas, tiendas, artículos, movimientos, clientes, pedidos, ventas, facturas y sus detalles. Dos usuarios guardando simultáneamente pueden calcular el mismo identificador y provocar errores o duplicados.

Acción recomendada: migrar progresivamente a claves autoincrementales o secuencias protegidas. Los códigos comerciales visibles deben separarse de las claves internas.

### 4. Importes almacenados como `float`

Precios, impuestos, pagos, totales, caja y stock utilizan `float`. Ese tipo puede introducir diferencias de redondeo en facturación y cierres de caja.

Acción recomendada: usar `decimal` con precisión definida para dinero y cantidades. Esta conversión debe realizarse mediante migraciones verificadas y conciliación de datos.

### 5. Operaciones que modifican datos mediante GET

Hay rutas GET que generan ventas, albaranes o facturas. Una recarga, un crawler o una previsualización del navegador podría repetir la operación.

Acción recomendada: convertir las acciones de negocio en POST, exigir CSRF y hacerlas idempotentes cuando corresponda.

### 6. Controladores y vistas de gran tamaño

- `FacturasController`: más de 1.100 líneas.
- `ArticulosController`: más de 740 líneas.
- `PuntoVentaController`: más de 460 líneas.
- La vista experimental del punto de venta supera 950 líneas.

Actualmente los controladores mezclan validación, numeración, cálculo, inventario, pagos, archivos, persistencia y respuesta HTTP. Esto dificulta probar o modificar una parte sin afectar otra.

Acción recomendada: extraer servicios/acciones por caso de uso, manteniendo inicialmente los nombres de tablas, rutas y pantallas para evitar una reescritura riesgosa.

### 7. Errores internos visibles

Numerosos controladores muestran `getMessage()` directamente al usuario. Esto puede revelar información de SQL, rutas del servidor o detalles de integraciones.

Acción recomendada: registrar el detalle técnico y mostrar un mensaje seguro con un identificador de incidencia.

### 8. Cobertura automatizada insuficiente

Las pruebas actuales verifican solamente la redirección del invitado y la disponibilidad del login.

Acción recomendada: priorizar pruebas de aislamiento por tienda, permisos, numeración, inventario, totales, pagos, cierres de caja y facturación antes de reestructurar cada módulo.

## Ruta de evolución propuesta

1. **Base segura:** multitienda, autorización, errores, rutas mutables y pruebas de protección.
2. **Núcleo transaccional:** identificadores concurrentes, tipos decimales, cálculos centralizados y auditoría.
3. **Modularización:** acciones/servicios para inventario, compras, ventas, cajas y facturación.
4. **Administración avanzada:** panel configurable, indicadores, reportes, trazabilidad, notificaciones y flujos de aprobación.
5. **Integraciones y escalabilidad:** Domox, importaciones, colas, API y despliegue productivo observable.

La arquitectura funcional acordada elimina los albaranes como núcleo operativo. Su reemplazo progresivo por recepciones de compra, despachos configurables y movimientos de inventario está documentado en `docs/ARQUITECTURA_FLUJOS_OPERATIVOS.md`.

## Cambios iniciales aplicados

- Acceso local canónico en `http://localhost/roccocode/`, sin exponer `/public` en la URL.
- Compatibilidad mediante redirección de los enlaces antiguos que contenían `/public`.
- Bloqueo web de configuración, código fuente y dependencias al servir el proyecto desde XAMPP.
- Indicadores del tablero calculados con datos reales de los últimos 30 días frente al período anterior.
- Cuarta tarjeta con el total de artículos de la tienda actual.
- Formato monetario uniforme y mensajes claros cuando las tablas del tablero están vacías.

No se alteraron tablas ni se eliminaron datos de negocio durante esta primera mejora.
