<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ComprobantesVenta
{
    public function venta(int $id, int $tiendaId): array
    {
        $factura = DB::table('punto_venta as v')
            ->join('tiendas as t', 't.id_tienda', '=', 'v.id_tienda')
            ->join('clientes as c', 'c.id_cliente', '=', 'v.id_cliente')
            ->where('v.id_tienda', $tiendaId)->where('v.id_venta', $id)
            ->first(['v.id_venta', 'v.total', 'v.subtotal', 'v.moneda_operacion', 'v.bcv_bs_por_usd', 'v.bcv_fecha_valor',
                'v.igtf_monto', 'v.impuesto', 'v.descuento', 'v.envio', 'v.fecha_creacion', 'v.cambio', 'v.por_pagar',
                'v.codigo_venta as codigo_factura', 't.nombre as nombre_tienda', 't.direccion as direccion_tienda',
                't.telefono as telefono_tienda', 't.correo as correo_tienda', 'c.telefono', 'c.correo',
                DB::raw("COALESCE(NULLIF(v.cliente_ocasional, ''), c.nombre_cliente) as nombre_cliente")]);
        abort_unless($factura, 404);
        $facturaArticulos = DB::table('punto_venta_detalles as d')->join('articulos as a', 'a.id_articulo', '=', 'd.id_articulo')
            ->where('d.id_venta', $id)->orderBy('d.id_venta_detalles')->get(['a.nombre_articulo', 'd.precio', 'd.cantidad', 'd.total']);
        $facturaPagos = DB::table('punto_venta_detalles_pagos as p')->join('metodos_pagos as m', 'm.id_metodo', '=', 'p.id_metodo')
            ->where('p.id_venta', $id)->orderBy('p.id_venta_detalles_pagos')->get(['m.nombre_metodo', 'p.cantidad']);
        return compact('factura', 'facturaArticulos', 'facturaPagos') + ['tipoComprobante' => 'venta'];
    }

    public function factura(int $id, int $tiendaId): array
    {
        $factura = DB::table('facturas as f')->join('tiendas as t', 't.id_tienda', '=', 'f.id_tienda')
            ->leftJoin('clientes as c', 'c.id_cliente', '=', 'f.id_cliente')
            ->where('f.id_tienda', $tiendaId)->where('f.id_factura', $id)->where('f.tipo', 'VENT')
            ->first(['f.id_factura', 'f.codigo_factura', 'f.origen', 'f.total', 'f.impuesto', 'f.descuento', 'f.envio',
                'f.igtf_monto', 'f.moneda_operacion', 'f.bcv_bs_por_usd', 'f.bcv_fecha_valor', 'f.fecha_creacion',
                't.nombre as nombre_tienda', 't.direccion as direccion_tienda', 't.telefono as telefono_tienda',
                't.correo as correo_tienda', 'c.nombre_cliente', 'c.telefono', 'c.correo']);
        abort_unless($factura, 404);
        $facturaArticulos = DB::table('facturas_detalles as d')->join('articulos as a', 'a.id_articulo', '=', 'd.id_articulo')
            ->where('d.id_factura', $id)->orderBy('d.id_factura_detalle')->get(['a.nombre_articulo', 'd.precio', 'd.cantidad', 'd.total']);
        $facturaPagos = DB::table('facturas_detalles_pagos as p')->join('metodos_pagos as m', 'm.id_metodo', '=', 'p.id_metodo')
            ->where('p.id_factura', $id)->orderBy('p.id_factura_detalles_pagos')->get(['m.nombre_metodo', 'p.cantidad']);
        $factura->subtotal = $facturaArticulos->sum('total');
        $factura->cambio = max(0, round($facturaPagos->sum('cantidad') - $factura->total, 2));
        $factura->por_pagar = max(0, round($factura->total - $facturaPagos->sum('cantidad'), 2));
        if (ctype_digit((string) $factura->origen) && (int) $factura->origen > 0) {
            $ocasional = DB::table('punto_venta')->where('id_tienda', $tiendaId)->where('id_venta', $factura->origen)->value('cliente_ocasional');
            if (filled($ocasional)) $factura->nombre_cliente = $ocasional;
        }
        return compact('factura', 'facturaArticulos', 'facturaPagos') + ['tipoComprobante' => 'factura'];
    }

    public function facturaDeVenta(int $id, int $tiendaId): array
    {
        $facturaId = DB::table('facturas')->where('id_tienda', $tiendaId)->where('tipo', 'VENT')
            ->where(fn ($q) => $q->where('origen', (string) $id)->orWhere('origen', 'like', $id.'-%')
                ->orWhere('origen', 'like', '%-'.$id)->orWhere('origen', 'like', '%-'.$id.'-%'))
            ->orderByDesc('id_factura')->value('id_factura');
        abort_unless($facturaId, 404, 'Esta venta todavía no tiene una factura registrada.');
        return $this->factura((int) $facturaId, $tiendaId);
    }
}
