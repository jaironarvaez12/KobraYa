# ERP y web comercial

KobraYa se mantiene en este repositorio como aplicación Laravel independiente. Incluye los módulos internos y las tiendas de cada empresa.

La página de servicios de Roccocode, su CSS y JavaScript y las pruebas específicas de esa web no forman parte del ERP. La carpeta `resources/views/marketing` que permanece aquí contiene las campañas y el seguimiento de clientes del propio ERP.

La copia se preparó desde el espacio de trabajo del ERP sin modificar la instalación local existente. Los seeders y activos específicos de un cliente de demostración se excluyen. Los seeders generales de roles y de configuración administrativa se conservan.

Al configurar un dominio del ERP, usa `public/` como raíz. En el servidor se crean `.env`, las dependencias y los directorios de datos. Las fotografías de productos y la identidad de cada empresa se cargan desde el sistema y no se suben a Git.
