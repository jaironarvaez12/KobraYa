# Administración global de KobraYa

La cuenta de plataforma se identifica por `users.es_superadministrador`. El rol **administrador de empresa** conserva alcance limitado a sus empresas y sucursales autorizadas; no concede administración global.

## Desde el ERP

- El superadministrador dispone de **Administración global** en el menú y accesos a todas las tiendas, empresas, licencias y usuarios.
- El selector de sucursal muestra todos los negocios, sin exigir una asignación en `usuarios_tiendas` para la cuenta de plataforma.
- **Usuarios** abre el directorio global dentro de la interfaz del ERP. Permite filtrar por empresa, nombre, correo y estado.
- **Gestionar equipo** selecciona explícitamente la sucursal correspondiente y abre sus usuarios. Las modificaciones se realizan con esa empresa activa.
- El inicio y los informes operativos corresponden a la sucursal seleccionada. No mezclan automáticamente operaciones ni monedas de empresas diferentes.
- En la gestión de tiendas, **Abrir ERP** permite revisar su operación. El superadministrador puede revisar negocios con licencia vencida o suspendida; esto no renueva ni reactiva las licencias de los clientes.

Los clientes siguen sujetos a sus asignaciones, permisos y licencias. Nadie puede suspender su propia cuenta desde la gestión de usuarios. Estas mejoras no promueven automáticamente ninguna cuenta existente a superadministrador.
