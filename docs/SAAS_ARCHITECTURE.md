# Arquitectura SaaS multiempresa de Roccocode

## Fronteras de autorización

- `users.es_superadministrador` identifica al propietario de la plataforma. No es asignable mediante formularios ni por un rol de tienda.
- Los roles Spatie (`administrador`, `gerente`, `vendedor`, `cajero`) regulan la operación dentro de las tiendas.
- `usuarios_tiendas` conserva la pertenencia de un usuario a una o varias tiendas y su campo `activo` permite suspender solamente esa asignación, sin afectar el acceso del mismo usuario a otras tiendas.
- La tienda efectiva siempre proviene de la sesión validada contra `usuarios_tiendas`; los identificadores enviados por formularios no determinan por sí solos el contexto.
- `EnsureRecursosTienda` rechaza con 404 los recursos de otra tienda antes de llegar al controlador.
- `EnsureSuscripcionVigente` comprueba la licencia en cada solicitud protegida y responde 423 a solicitudes JSON bloqueadas.

## Suscripciones

Estados admitidos: `PRUEBA`, `ACTIVA`, `VENCIDA`, `SUSPENDIDA`, `CANCELADA`.

Transiciones implementadas:

- creación de prueba → `PRUEBA`;
- vencimiento temporal detectado en servidor → `VENCIDA`;
- renovación pagada → `ACTIVA`;
- suspensión administrativa → `SUSPENDIDA`;
- cancelación administrativa → `CANCELADA`;
- reactivación de una suspensión → estado vigente anterior o `VENCIDA` si la fecha ya pasó.
- una prueba asignada explícitamente por el superadministrador → `PRUEBA`;
- una renovación desde `VENCIDA`, `SUSPENDIDA` o `CANCELADA` → `ACTIVA`.

Las fechas se almacenan en UTC. La interfaz las muestra en `America/Caracas`. El vencimiento se compara en servidor; no existe un contador de navegador con autoridad.

Una renovación usa una transacción con bloqueo de fila. Si aún queda vigencia, suma el período desde el vencimiento actual; si ya venció, lo suma desde el momento de renovación. `pagos_suscripciones.clave_idempotencia` impide duplicados por doble envío.

## Transición de datos existentes

La migración `2026_10_11_000500_create_saas_platform_tables` es aditiva. Crea un plan técnico de continuidad y una suscripción `ACTIVA`, sin vencimiento y marcada como `migrada`, para cada tienda preexistente. Así, activar el control de licencias no bloquea clientes actuales. Las nuevas tiendas reciben una prueba configurable.

La migración `2026_10_12_000600_scope_legacy_catalogs_to_stores` agrega el contexto de tienda a documentos fiscales, impuestos, tarifas y grupos de clientes, además del estado por asignación de usuario. Los registros heredados se asocian a la primera sede existente sin eliminarlos ni duplicarlos.

## Identidad de tienda

Se reutilizan `tiendas` y `empresas` para nombre comercial, dirección, contacto, razón social y RIF. Solo se añadieron los campos visuales `imagen_oscura`, `favicon`, `color_acento` y `estado_plataforma`.

Los archivos nuevos se guardan en el disco privado `local`, bajo `tenant-branding/{id_tienda}`. Se entregan mediante una ruta autenticada ligada a la tienda activa. Los documentos pueden incrustarlos como `data:` URI mediante `App\Support\MarcaTienda`.

## Rutas principales

- `/plataforma`: panel exclusivo del superadministrador.
- `/plataforma/tiendas`: clientes, tiendas, pruebas, suspensiones y renovaciones.
- `/plataforma/planes`: planes comerciales configurables.
- `/plataforma/equipo`: creación y suspensión segura de otros administradores globales.
- `/identidad-tienda`: identidad del negocio activo; solo administrador de tienda.
- `/mi-suscripcion`: estado de licencia en modo lectura; solo administrador de tienda.
- `/licencia-vencida`: única vista operativa accesible con una licencia bloqueada, junto con cambio de tienda, archivos de marca y cierre de sesión.

## Variables de entorno

- `SAAS_DISPLAY_TIMEZONE=America/Caracas`
- `SAAS_DEFAULT_TRIAL_DAYS=15`
- `SAAS_SUPPORT_EMAIL=`
- `SAAS_SUPPORT_PHONE=`

El administrador inicial configurado mediante `ADMIN_EMAIL` se marca como superadministrador al ejecutar `UsersSeeder`; su contraseña existente nunca se reemplaza.
