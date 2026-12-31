# Módulo de facturación digital

Este módulo separa las facturas internas del ERP de los documentos confirmados por una imprenta digital o proveedor tecnológico.

## Principios

- Una factura de `facturas` sigue siendo interna hasta que un proveedor confirma la emisión.
- Las credenciales se almacenan con el cast cifrado de Laravel y no se vuelven a mostrar.
- Cada conexión, documento y evento pertenece a la tienda activa.
- Cada solicitud usa una clave de idempotencia estable para evitar duplicados.
- Los fallos de transporte dejan el documento en `CONTINGENCIA`; nunca se crea una segunda copia al reintentar.
- El snapshot conserva emisor, receptor, moneda, tasa, líneas y totales utilizados en el momento de preparación.

## Flujo

1. El administrador crea una conexión en `Configuración > Facturación digital`.
2. Configura primero el ambiente de pruebas y ejecuta **Probar conexión**.
3. Opcionalmente registra las series indicadas por la imprenta.
4. Habilita la emisión únicamente después de una prueba correcta.
5. Prepara una factura interna. Esta acción no realiza una emisión.
6. Revisa el snapshot y confirma el envío.
7. El documento queda `EMITIDA`, `PENDIENTE_CONFIRMACION`, `RECHAZADA` o `CONTINGENCIA` según la respuesta.

## Incorporar un proveedor real

1. Crear un conector que implemente `App\Contracts\ConectorFiscal`.
2. Registrarlo en `AdministradorConectoresFiscales` mediante un identificador de driver.
3. Agregar la definición del proveedor a `config/facturacion_fiscal.php`.
4. Mapear explícitamente los campos de respuesta para número fiscal, número de control y hash.
5. Añadir pruebas con `Http::fake()` para aceptación, rechazo, timeout e idempotencia.
6. Validar el payload y los documentos resultantes con la imprenta y el asesor tributario antes de producción.

El conector `generico_json` sirve para preparar integraciones REST, pero sus rutas y mapeos deben adaptarse a la documentación contractual del proveedor seleccionado.
