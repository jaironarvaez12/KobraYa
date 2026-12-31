# Preparación de Cashea

Estado: preparación interna y simulación local. No es una integración certificada, no contacta a Cashea y no habilita cobros reales en POS o tienda web.

## Fuentes consultadas

- https://www.cashea.app/comercios
- https://www.cashea.app/preguntas-frecuentes/c/vender-con-cashea
- https://www.cashea.app/preguntas-frecuentes/c/cashea-en-mi-establecimiento

Cashea indica que la integración y las pruebas se coordinan después de la aprobación del comercio y que se identifican sucursales y cajas. No se encontró una especificación pública completa de la API. No se han supuesto endpoints, cabeceras, firmas, comisiones ni planes de cuotas.

## Implementado

- Configuración → Cashea, únicamente para administradores de la empresa activa.
- Un registro independiente por sucursal y ambiente PRUEBAS/PRODUCCION. Credencial cifrada mediante Laravel y oculta en serializaciones, formularios y datos de validación anteriores.
- Cuenta de liquidación validada dentro de la misma sucursal y empresa. Guardarla no altera saldos.
- Simulador siempre local y en PRUEBAS: total = inicial + financiado, calculado en centavos. No decide elegibilidad ni ofrece un plan real.
- Operaciones con UUID, idempotencia, huella de importes, versión para cambios concurrentes, actor, fechas y copia histórica de tasa BCV si está disponible. El snapshot se cifra.
- Resultados simulados PENDIENTE → APROBADA/RECHAZADA/CANCELADA. Aprobar una prueba no confirma una venta ni una obligación financiera.
- Contrato interno `ConectorCashea` y adaptador `ConectorCasheaPendiente` que rechaza todas las operaciones externas. No hay receptor público de notificaciones sin autenticación verificada.

## Pendiente para habilitar operaciones reales

1. Obtener de Cashea la documentación contractual y técnica, ambientes, credenciales, identificadores, monedas y planes admitidos, ciclo de autorización/cancelación/devolución, QR/enlace y condiciones de liquidación.
2. Implementar el adaptador con URLs oficiales fijas por ambiente, TLS verificado, tiempos límite, protección de secretos y errores depurados. No usar la API del Merchant Web extraída del navegador ni credenciales de usuarios finales.
3. Crear solicitudes desde importes y productos calculados por el servidor para un carrito/pedido propio. Verificar vigencia, total, moneda, sucursal y referencia antes de aceptar resultados. Conservar la tasa de cada operación.
4. Integrar en POS y tienda web únicamente tras verificar respuestas servidor a servidor. Un retorno del navegador o un mensaje del comprador no prueba la aprobación ni el pago inicial.
5. Implementar notificaciones según el mecanismo oficial (firma/autenticación, fechas, idempotencia, referencias y transiciones). Los reintentos de red con resultado incierto no deben generar otra solicitud ni otro cobro.
6. Separar inicial cobrada, monto financiado y dinero efectivamente liquidado. Registrar la cuenta por cobrar a quien corresponda según contrato. No sumar lo financiado al banco antes de recibir la liquidación ni crear una deuda duplicada al comprador.
7. Conciliar liquidaciones, comisiones, cancelaciones y devoluciones con sus referencias; aplicar las reglas fiscales que correspondan al negocio y al cobro. No fijar tasas comerciales ni IGTF por suposiciones.
8. Certificar pruebas con Cashea y habilitar producción mediante una activación controlada por sucursal. Las simulaciones nunca se promoverán a producción.

La afiliación, las credenciales y la documentación deben corresponder a cada comercio. Completar el checklist no verifica la conectividad ni sustituye la aprobación de Cashea.

## Pruebas

`php artisan test --filter=CasheaTest`

La preparación puede desplegarse con la migración aditiva `2026_12_06_120000_prepare_cashea_integration.php`. No convierte métodos de pago existentes ni modifica ventas, inventario, caja o bancos.
