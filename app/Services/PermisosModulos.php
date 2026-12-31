<?php

namespace App\Services;

use App\Models\PerfilEmpresa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class PermisosModulos
{
    private const MAPA = [
        'compras.operar' => [
            'compras.nueva', 'proveedores.*', 'proveedoresactivar', 'solicitudes-compra.*', 'ordenes-compra.*',
            'recepciones-compra.*', 'comppedidos.*', 'facturapedido', 'facturascrearlote', 'facturascompras*',
            'crearfacturacompra', 'verfacturacompra*', 'buscararticulosalidas', 'buscararticuloscompras',
        ],
        'ventas.operar' => [
            'clientes.*', 'clientesactivar', 'historialclientes', 'imprimirmovimientoscliente', 'buscarusuario',
            'presupuestos.*', 'pedidos.*', 'punto.*', 'ventas-espera.*', 'restaurante.*', 'despachos-venta.*', 'pedidos-web.*',
            'facturas.*', 'facturasventas*', 'facturascrearloteventas', 'generarventa', 'crearfactura',
            'verfacturaventa*', 'facturapedidoventa', 'facturapresupuesto', 'tarifaclientes',
            'buscararticulosalidas', 'buscararticuloscompras', 'articulos.porAlmacen', 'stockarticulos',
            'cajas.abrir', 'cajas.cerrar', 'cajas.totales',
        ],
        'inventario.operar' => [
            'almacenes.*', 'articulos.*', 'inventario-operaciones.*', 'movimientos-inventario.*', 'categorias.*',
            'unidades.*', 'cargararticulos', 'guardararticulosexcell', 'stockarticulos', 'importararticulo',
            'historialarticulos', 'imprimirmovimientos',
        ],
        'cajas.operar' => ['cajas.*', 'caja-chica.*', 'cartera.*', 'bancos.*', 'cierres-caja.*', 'gastos.*'],
        'reportes.ver' => ['reporteshistorialcajas', 'reporteshistorialcajadetalle', 'reportes.cartera.*', 'reportes.rentabilidad.*', 'cierres-caja.index', 'cierres-caja.show'],
        'marketing.operar' => ['marketing.*'],
        'consultas.ver' => ['impuestos.index', 'monedas.index'],
    ];

    private const RUTAS_COMUNES = [
        'inicio', 'licencia.vencida', 'cambiar.tienda', 'tienda.seleccionar', 'tienda.marca.archivo',
    ];


    public const ACCIONES = [
        'ver' => 'Ver',
        'crear' => 'Crear',
        'editar' => 'Editar',
        'eliminar' => 'Eliminar / anular',
    ];

    public const MODULOS = [
        'ventas' => ['nombre' => 'Ventas', 'permiso' => 'ventas.operar', 'acciones' => ['ver', 'crear', 'editar', 'eliminar']],
        'compras' => ['nombre' => 'Compras', 'permiso' => 'compras.operar', 'acciones' => ['ver', 'crear', 'editar', 'eliminar']],
        'inventario' => ['nombre' => 'Inventario', 'permiso' => 'inventario.operar', 'acciones' => ['ver', 'crear', 'editar', 'eliminar']],
        'finanzas' => ['nombre' => 'Finanzas', 'permiso' => 'cajas.operar', 'acciones' => ['ver', 'crear', 'editar', 'eliminar']],
        'reportes' => ['nombre' => 'Reportes', 'permiso' => 'reportes.ver', 'acciones' => ['ver']],
        'marketing' => ['nombre' => 'Marketing y seguimiento', 'permiso' => 'marketing.operar', 'acciones' => ['ver', 'crear', 'editar', 'eliminar']],
        'consultas' => ['nombre' => 'Monedas e impuestos', 'permiso' => 'consultas.ver', 'acciones' => ['ver']],
    ];

    public static function ampliarModulos(array $permisos): array
    {
        $matriz = [];
        foreach (self::MODULOS as $modulo => $configuracion) {
            $matriz[$modulo] = in_array($configuracion['permiso'], $permisos, true)
                ? $configuracion['acciones'] : [];
        }

        return $matriz;
    }

    public static function puedeAccederRuta(User $usuario, string $ruta, string $metodo = 'GET'): bool
    {
        if ($usuario->esSuperadministrador() || $usuario->administraEmpresa((int) session('empresa_actual'))
            || Str::is(self::RUTAS_COMUNES, $ruta)) {
            return true;
        }

        foreach (self::MAPA as $permiso => $rutas) {
            if (Str::is($rutas, $ruta) && $usuario->puedeUsarModulo($permiso, self::accionRuta($ruta, $metodo))) {
                return true;
            }
        }

        return false;
    }

    public static function restriccionesVisuales(User $usuario): array
    {
        if ($usuario->esSuperadministrador() || $usuario->administraEmpresa((int) session('empresa_actual'))) {
            return [];
        }

        $restricciones = [];
        foreach (app('router')->getRoutes() as $ruta) {
            if (!in_array('permiso.operativo', $ruta->gatherMiddleware(), true) || !$ruta->getName()) {
                continue;
            }
            foreach (array_diff($ruta->methods(), ['HEAD']) as $metodo) {
                if (!self::puedeAccederRuta($usuario, $ruta->getName(), $metodo)) {
                    $restricciones[] = ['path' => parse_url(url($ruta->uri()), PHP_URL_PATH), 'method' => $metodo];
                }
            }
        }

        return $restricciones;
    }

    public static function porRol(Role $rol, int $empresaId): array
    {
        if ($rol->name === 'administrador') {
            return self::ampliarModulos(array_column(self::MODULOS, 'permiso'));
        }

        $perfil = PerfilEmpresa::where('id_empresa', $empresaId)->where('role_id', $rol->id)->first();
        if ($perfil) {
            return $perfil->permisos;
        }

        return self::ampliarModulos([...$rol->permissions->pluck('name')->all(), 'consultas.ver']);
    }

    public static function validar(Request $request): array
    {
        $reglas = ['permisos_detallados' => ['sometimes', 'array:'.implode(',', array_keys(self::MODULOS))]];
        foreach (self::MODULOS as $modulo => $configuracion) {
            $reglas['permisos_detallados.'.$modulo] = ['sometimes', 'array', 'list'];
            $reglas['permisos_detallados.'.$modulo.'.*'] = ['string', 'distinct', Rule::in($configuracion['acciones'])];
        }
        $datos = $request->validate($reglas)['permisos_detallados'] ?? [];
        $matriz = [];
        foreach (self::MODULOS as $modulo => $configuracion) {
            $acciones = $datos[$modulo] ?? [];
            $matriz[$modulo] = $acciones === [] ? [] : array_values(array_unique(['ver', ...$acciones]));
        }

        return $matriz;
    }

    public static function accionRuta(string $ruta, string $metodo): string
    {
        if (Str::is([
            'punto.index', 'generarventa', 'crearfactura', 'crearfacturacompra', 'compras.nueva', 'facturas*crear*',
            'facturascrearlote*', 'cargararticulos', 'cajas.abrir', 'caja-chica.movimientos.store',
            'cartera.cobrar.abonos.store', 'cartera.pagar.abonos.store',
        ], $ruta)) {
            return 'crear';
        }
        if (Str::is(['*.cancelar', '*.reversar'], $ruta)) {
            return 'eliminar';
        }
        if (Str::is([
            '*activar', 'pedidos-web.confirmar', 'recepciones-compra.confirmar', 'cajas.cerrar', 'cartera.sincronizar', 'cierres-caja.revisar', 'gastos.pagar', 'marketing.campanas.preparar', 'marketing.campanas.contacto',
            'inventario-operaciones.*', 'importararticulo',
        ], $ruta) && $metodo !== 'GET') {
            return 'editar';
        }
        $accion = Str::afterLast($ruta, '.');

        return match ($accion) {
            'create', 'store' => 'crear',
            'edit', 'update' => 'editar',
            'destroy' => 'eliminar',
            default => match ($metodo) {
                'POST' => 'crear',
                'PUT', 'PATCH' => 'editar',
                'DELETE' => 'eliminar',
                default => 'ver',
            },
        };
    }
}
