# Arquitectura operativa de compras y ventas

Estado: decisión funcional aprobada para la reestructuración.

## Estado de implementación

- [x] Validación de la tienda de sesión contra las tiendas asignadas al usuario.
- [x] Contexto de empresa actual derivado de la tienda autorizada.
- [x] Configuración empresarial de los modos de compras y ventas.
- [x] Órdenes de compra con importes decimales y numeración concurrente.
- [x] Recepciones parciales separadas de la factura.
- [x] Compra directa con recepción automática configurable.
- [x] Libro nuevo e inmutable de movimientos de inventario.
- [x] Protección contra confirmación duplicada de una recepción.
- [x] Menú nuevo de órdenes, recepciones y movimientos sin albaranes visibles.
- [ ] Facturas de proveedor, cuentas por pagar y pagos.
- [ ] Solicitudes, cotizaciones, comparativos y aprobaciones.
- [ ] Pedidos de venta, despacho configurable y nuevo flujo POS.
- [ ] Facturas de cliente, cuentas por cobrar y cobros.
- [ ] Migración final y retiro físico del código de albaranes.

## Decisión principal

RoccoCode no utilizará albaranes como núcleo de compras o ventas.

El inventario cambiará únicamente por un hecho físico confirmado:

- En compras: una **recepción de mercancía** confirmada.
- En ventas empresariales: un **despacho** confirmado.
- En ventas POS: la confirmación de la venta podrá generar automáticamente la salida de inventario dentro de la misma transacción.
- En devoluciones y ajustes: la confirmación del movimiento correspondiente.

Recepción y despacho son operaciones de almacén y trazabilidad. No serán facturas ni documentos fiscales, y no se obligará al comercio pequeño a gestionarlos en una pantalla separada.

## Separación organizativa

La nueva arquitectura debe distinguir tres niveles que actualmente se mezclan:

| Nivel | Uso |
|---|---|
| Empresa | Propietario de los datos y límite de seguridad del SaaS |
| Tienda o sucursal | Unidad comercial desde la que opera el usuario |
| Almacén | Ubicación física que mantiene existencias |

Por compatibilidad se conservarán inicialmente `id_empresa`, `id_tienda` e `id_almacen`. Las operaciones deberán validar los tres niveles cuando corresponda.

## Modos configurables por empresa

### Compras

#### Compra directa

Pensada para comercios pequeños.

```text
COMPRA DIRECTA
      │
      ├──► RECEPCIÓN AUTOMÁTICA ──► INVENTARIO +
      ├──► FACTURA / CUENTA POR PAGAR
      └──► PAGO, SI ES AL CONTADO
```

El usuario verá una sola pantalla. El sistema registrará internamente los movimientos necesarios de forma atómica y trazable.

#### Compra con orden

```text
ORDEN DE COMPRA
      │
      ├──► RECEPCIÓN 1 ──► INVENTARIO +
      ├──► RECEPCIÓN 2 ──► INVENTARIO +
      ├──► FACTURA(S) DEL PROVEEDOR ──► CUENTAS POR PAGAR
      └──► PAGO(S)
```

#### Compra completa

```text
SOLICITUD DE COMPRA
      ▼
APROBACIÓN
      ▼
SOLICITUD DE COTIZACIONES
      ▼
COMPARATIVO DE OFERTAS
      ▼
ORDEN DE COMPRA
      ▼
RECEPCIÓN(ES) ──► INVENTARIO +
      ▼
FACTURA(S) DEL PROVEEDOR ──► CUENTAS POR PAGAR
      ▼
PAGO(S)
```

### Ventas

#### Venta POS

```text
VENTA
  ├──► INVENTARIO -
  ├──► FACTURA / COMPROBANTE
  └──► COBRO
```

Todo se confirma en una sola operación. Si falla el pago, el movimiento o la factura, se revierte la transacción completa.

#### Venta con pedido

```text
COTIZACIÓN
      ▼
PEDIDO DE VENTA
      ▼
PREPARACIÓN
      ▼
DESPACHO(S) ──► INVENTARIO -
      ▼
FACTURA(S) AL CLIENTE ──► CUENTAS POR COBRAR
      ▼
COBRO(S)
```

La cotización será opcional. El pedido podrá crearse directamente.

## Reglas que no se deben romper

1. Una orden puede tener varias recepciones o despachos.
2. Una orden puede tener varias facturas.
3. Una factura puede tener varios pagos o cobros.
4. Recibir mercancía modifica inventario; registrar la factura del proveedor no vuelve a modificarlo.
5. Despachar mercancía modifica inventario; facturar al cliente no vuelve a descontarlo.
6. Ningún documento anterior desaparece al crear el siguiente.
7. Una anulación confirmada se compensa con movimientos inversos; no se borran documentos ni movimientos.
8. Todo documento conserva empresa, tienda, usuario, fecha, estado y origen.
9. Cada detalle conserva el vínculo con el detalle que lo originó para calcular cantidades pendientes.
10. Toda acción crítica se ejecuta con POST/PUT y dentro de una transacción de base de datos.

## Estados mínimos

### Solicitud de compra

`BORRADOR → PENDIENTE_APROBACION → APROBADA | RECHAZADA | CANCELADA`

### Orden de compra

`BORRADOR → EMITIDA → PARCIALMENTE_RECIBIDA → RECIBIDA → CERRADA`

También puede terminar en `CANCELADA` cuando no tenga recepciones incompatibles con la cancelación.

### Recepción

`BORRADOR → CONFIRMADA → DEVUELTA_PARCIAL | DEVUELTA_TOTAL`

### Pedido de venta

`BORRADOR → CONFIRMADO → EN_PREPARACION → PARCIALMENTE_DESPACHADO → DESPACHADO → CERRADO`

### Factura

`BORRADOR → EMITIDA → PARCIALMENTE_PAGADA → PAGADA | ANULADA`

Los estados se cambiarán mediante acciones de dominio; no mediante actualizaciones libres desde formularios.

## Entidades propuestas

### Compras

- `solicitudes_compra` y `solicitudes_compra_detalles`
- `cotizaciones_proveedor` y `cotizaciones_proveedor_detalles`
- `comparativos_compra` y `comparativos_compra_ofertas`
- `ordenes_compra` y `ordenes_compra_detalles`
- `recepciones_compra` y `recepciones_compra_detalles`
- `facturas_proveedor` y `facturas_proveedor_detalles`
- `cuentas_pagar`
- `pagos_proveedor`
- `devoluciones_proveedor` y `devoluciones_proveedor_detalles`

### Ventas

- `cotizaciones_venta` y `cotizaciones_venta_detalles`
- `pedidos_venta` y `pedidos_venta_detalles`
- `despachos_venta` y `despachos_venta_detalles`
- `facturas_cliente` y `facturas_cliente_detalles`
- `cuentas_cobrar`
- `cobros_cliente`
- `devoluciones_cliente` y `devoluciones_cliente_detalles`

### Núcleo compartido

- `movimientos_inventario`
- `existencias_almacen`
- `series_documentos`
- `flujos_aprobacion`
- `pasos_aprobacion`
- `solicitudes_aprobacion`
- `decisiones_aprobacion`
- `documentos_relacionados`
- `eventos_auditoria`
- `configuraciones_operativas`
- `modulos_empresa`

Los nombres definitivos se ajustarán a las convenciones actuales de RoccoCode durante la implementación. No se reemplazarán todas las tablas en una sola entrega.

## Trazabilidad sin transformar documentos

Cada documento conserva su identidad y se relaciona con los demás:

```text
SC-00025  Solicitud de compra
    └─ COT-00013  Comparativo
         └─ OC-00056  Orden de compra
              ├─ REC-00078  Recepción parcial
              ├─ REC-00082  Recepción final
              ├─ FP-001458  Factura proveedor
              └─ PAG-00091  Pago
```

La relación no dependerá únicamente de un campo genérico `origen`. Se almacenarán claves foráneas en los detalles y una relación documental adicional para construir el historial completo.

## Motor de aprobaciones

El motor será compartido por compras, descuentos, anulaciones, ajustes, devoluciones y pagos.

Ejemplo configurable:

| Desde | Hasta | Responsable |
|---:|---:|---|
| 0 | 100 | Sin aprobación |
| 100,01 | 1.000 | Supervisor |
| 1.000,01 | 5.000 | Gerente |
| 5.000,01 | Sin límite | Director |

Las reglas pertenecerán a la empresa y podrán considerar importe, sucursal, categoría, centro de costo y tipo de operación.

## Migración desde el sistema actual

| Elemento actual | Destino |
|---|---|
| `comp_pedidos` | Base temporal para órdenes/compras directas |
| `punto_venta` | Base temporal para ventas POS/pedidos de venta |
| `presupuestos` | Evolucionará a cotizaciones de venta |
| `albaranes*` | Se retirará cuando recepciones y despachos estén operativos |
| `facturas` | Se separará progresivamente entre proveedor y cliente |
| `inve_movimientos` | Evolucionará al libro inmutable de movimientos de inventario |
| `stock_almacenes` | Evolucionará a existencias por almacén con control concurrente |

Durante la transición no se renombrarán rutas para apuntar a lógica antigua con una etiqueta nueva. Primero se construirán recepciones, movimientos y pruebas; después se ocultarán y retirarán los albaranes.

## Orden de implementación

1. Contexto empresa/tienda/almacén y permisos.
2. Libro de movimientos y existencias concurrentes.
3. Órdenes de compra y compra directa.
4. Recepciones parciales y devoluciones.
5. Facturas de proveedor, cuentas por pagar y pagos.
6. Pedidos de venta, POS y despachos configurables.
7. Facturas de cliente, cuentas por cobrar y cobros.
8. Solicitudes, cotizaciones, comparativos y aprobaciones.
9. Retiro definitivo de rutas, vistas, controladores y tablas de albaranes.
