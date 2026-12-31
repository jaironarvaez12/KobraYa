<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnsureRecursosTienda
{
    private const RECURSOS = [
        'almacene' => ['almacenes', 'id_almacen'], 'id_almacen' => ['almacenes', 'id_almacen'],
        'articulo' => ['articulos', 'id_articulo'], 'id_articulo' => ['articulos', 'id_articulo'],
        'categoria' => ['categorias', 'id_categoria'], 'unidade' => ['unidades', 'id_unidad'],
        'cliente' => ['clientes', 'id_cliente'], 'id_cliente' => ['clientes', 'id_cliente'],
        'proveedore' => ['proveedores', 'id_proveedor'], 'id_proveedor' => ['proveedores', 'id_proveedor'],
        'caja' => ['cajas', 'id_caja'], 'cajaChica' => ['cajas_chicas', 'id'],
        'gasto' => ['gastos_operativos', 'id'], 'gastoFijo' => ['gastos_fijos', 'id'], 'campana' => ['campanas_marketing', 'id'],
        'cuentaBancaria' => ['cuentas_bancarias', 'id'], 'movimientoBancario' => ['movimientos_bancarios', 'id'],
        'metodos_pago' => ['metodos_pagos', 'id_metodo'],
        'solicitudesCompra' => ['solicitudes_compra', 'id'],
        'ordenCompra' => ['ordenes_compra', 'id_orden_compra'],
        'recepcionCompra' => ['recepciones_compra', 'id_recepcion_compra'],
        'ventaEnEspera' => ['ventas_en_espera', 'id'],
        'mesa' => ['restaurante_mesas', 'id'],
        'comanda' => ['comandas_restaurante', 'id'],
        'presupuesto' => ['presupuestos', 'id_presupuesto'], 'id_presupuesto' => ['presupuestos', 'id_presupuesto'],
        'punto' => ['punto_venta', 'id_venta'], 'pedido' => ['punto_venta', 'id_venta'], 'id_venta' => ['punto_venta', 'id_venta'],
        'comppedido' => ['comp_pedidos', 'id_pedido'], 'id_pedido' => ['comp_pedidos', 'id_pedido'],
        'factura' => ['facturas', 'id_factura'],
        'integracionFiscal' => ['integraciones_fiscales', 'id'],
        'documentoFiscal' => ['documentos_fiscales', 'id'],
        'fiscal' => ['fiscal', 'id_fiscal'],
        'impuesto' => ['impuestos', 'id_impuesto'],
        'tarifa' => ['tarifas', 'id_tarifa'],
        'grupo' => ['grupos_clientes', 'id_grupo_cliente'],
    ];

    private const CAMPOS_ENTRADA = [
        'id_almacen' => ['almacenes', 'id_almacen'],
        'id_articulo' => ['articulos', 'id_articulo'],
        'id_categoria' => ['categorias', 'id_categoria'],
        'id_unidad' => ['unidades', 'id_unidad'],
        'id_cliente' => ['clientes', 'id_cliente'],
        'id_proveedor' => ['proveedores', 'id_proveedor'],
        'id_caja' => ['cajas', 'id_caja'],
        'id_metodo' => ['metodos_pagos', 'id_metodo'],
        'cuenta_bancaria_id' => ['cuentas_bancarias', 'id'],
        'id_iva' => ['impuestos', 'id_impuesto'],
        'id_impuesto' => ['impuestos', 'id_impuesto'],
        'id_tarifa' => ['tarifas', 'id_tarifa'],
        'id_grupo' => ['grupos_clientes', 'id_grupo_cliente'],
    ];

    public function handle(Request $request, Closure $next)
    {
        $tiendaId = (int) $request->session()->get('tienda_actual');
        foreach ($request->route()?->parameters() ?? [] as $nombre => $valor) {
            if (! isset(self::RECURSOS[$nombre]) || $valor === null) {
                continue;
            }
            [$tabla, $clave] = self::RECURSOS[$nombre];
            $id = $valor instanceof Model ? $valor->getKey() : $valor;
            if ($nombre === 'articulo' && $request->routeIs('buscararticulosalidas', 'buscararticuloscompras')) {
                continue;
            }
            abort_unless(
                DB::table($tabla)->where($clave, $id)->where('id_tienda', $tiendaId)->exists(),
                404
            );
        }

        $this->validarCampos($request->all(), $tiendaId);

        foreach (['datos_articulos', 'articulos'] as $campoJson) {
            $valor = $request->input($campoJson);
            if (is_string($valor) && $valor !== '') {
                $decodificado = json_decode($valor, true);
                if (is_array($decodificado)) {
                    $this->validarCampos($decodificado, $tiendaId);
                }
            }
        }

        $historial = $request->route('historial') ?? $request->route('id_historial') ?? $request->input('id_historial_caja');
        if (is_numeric($historial) && (int) $historial > 0) {
            abort_unless(
                DB::table('historial_cajas as hc')
                    ->join('cajas as c', 'c.id_caja', '=', 'hc.id_caja')
                    ->where('hc.id_historial_caja', (int) $historial)
                    ->where('c.id_tienda', $tiendaId)
                    ->exists(),
                404
            );
        }

        return $next($request);
    }

    private function validarCampos(array $datos, int $tiendaId): void
    {
        foreach ($datos as $campo => $valor) {
            if (is_array($valor)) {
                $this->validarCampos($valor, $tiendaId);
                continue;
            }
            if (! isset(self::CAMPOS_ENTRADA[$campo]) || ! is_numeric($valor) || (int) $valor <= 0) {
                continue;
            }
            [$tabla, $clave] = self::CAMPOS_ENTRADA[$campo];
            abort_unless(
                DB::table($tabla)->where($clave, (int) $valor)->where('id_tienda', $tiendaId)->exists(),
                404
            );
        }
    }
}
