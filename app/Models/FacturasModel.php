<?php

namespace App\Models;

use App\Models\Concerns\ConTasaBcv;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FacturasModel extends Model
{
     use HasFactory;
    use ConTasaBcv {
        datosCambioAlRegistrar as private cambioDeFacturaDirecta;
    }
  protected $table = 'facturas';
    protected $primaryKey = 'id_factura';

    protected $fillable = [
        'igtf_base', 'igtf_porcentaje', 'igtf_monto',
      
        'id_factura',
    	'codigo_factura',
    	'origen',
    	'tipo',
    	'id_tienda',
    	'codigo_factura',
        'creado_por',
        'fecha_creacion',
        'impuesto',
        'envio',
        'descuento',
        'total',
        'id_cliente',
        'id_almacen'
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcioon para formateo de la fecha

    protected function datosCambioAlRegistrar(): array
    {
        $origen = (string) $this->origen;
        if ($origen === '' || (ctype_digit($origen) && (int) $origen === 0)) {
            return $this->cambioDeFacturaDirecta();
        }

        [$tabla, $clave] = $this->tipo === 'VENT' ? ['punto_venta', 'id_venta'] : ['comp_pedidos', 'id_pedido'];
        $ids = array_unique(array_filter(explode('-', $origen), fn ($id) => ctype_digit($id) && (int) $id > 0));
        $campos = ['moneda_operacion', 'bcv_bs_por_usd', 'bcv_fecha_valor'];
        $operaciones = DB::table($tabla)->where('id_tienda', $this->id_tienda)->whereIn($clave, $ids)->get($campos);
        $valores = array_fill_keys($campos, null);
        if ($operaciones->isEmpty() || $operaciones->count() !== count($ids)) {
            return $valores;
        }

        $monedas = $operaciones->pluck('moneda_operacion')->unique();
        $valores['moneda_operacion'] = $monedas->count() === 1 ? $monedas->first() : null;
        $cotizaciones = $operaciones->unique(fn ($fila) => $fila->bcv_fecha_valor.'|'.$fila->bcv_bs_por_usd);
        if ($cotizaciones->count() === 1) {
            $valores['bcv_bs_por_usd'] = $cotizaciones->first()->bcv_bs_por_usd;
            $valores['bcv_fecha_valor'] = $cotizaciones->first()->bcv_fecha_valor;
        }

        return $valores;
    }





     public static function Ventas($IdFactura)
    {
        return DB::table('facturas as f')
        
                ->leftjoin('punto_venta as pv', 'pv.id_venta', '=', 'f.origen')
                ->leftjoin('users as u', 'u.id', '=', 'f.creado_por')
                ->leftjoin('clientes as c', 'c.id_cliente', '=', 'f.id_cliente')
                ->leftjoin('almacenes as al', 'al.id_almacen', '=', 'f.id_almacen')
                ->leftjoin('tiendas as t', 't.id_tienda', '=', 'f.id_tienda')
                ->select(
                    'f.codigo_factura',
                    'f.origen',
                    'pv.id_venta',
                    'u.name',
                    'c.nombre_cliente',
                    'c.telefono',
                    'c.direccion',
                    'c.correo',
                    't.id_tienda as id_tienda',
                    't.nombre as nombre_tienda',
                    't.telefono as telefono_tienda',
                    't.direccion as direccion_tienda',
                    't.correo as correo_tienda',
                    'al.id_almacen',
                    'al.nombre_almacen',
                    'f.fecha_creacion',
                    'f.moneda_operacion',
                    'f.bcv_bs_por_usd',
                    'f.bcv_fecha_valor',
                    'pv.estado_pago',
                    'pv.estatus',
                    'pv.subtotal',
                    'f.total',
                    'f.descuento',
                    'f.impuesto', 'f.igtf_monto', 'f.igtf_base', 'f.igtf_porcentaje',
                    'f.envio',
                    't.imagen',
                    'pv.codigo_venta',
                    'pv.id_serie',
                    'pv.codigo',
                    'f.id_factura',
                    'f.codigo_factura',
                    'f.origen',
                    'f.tipo',
                    'f.id_tienda',
                    'f.codigo_factura',
                  
                    )
                ->where('f.id_factura', '=', $IdFactura)
                ->where('f.id_tienda', (int) session('tienda_actual'))
                ->first();
    }
     public static function FacturasVentas($tiendaId)
    {
        return DB::table('facturas as f')
        
                ->leftjoin('punto_venta as pv', 'pv.id_venta', '=', 'f.origen')
                ->leftjoin('users as u', 'u.id', '=', 'f.creado_por')
                ->leftjoin('clientes as c', 'c.id_cliente', '=', 'f.id_cliente')
                ->leftjoin('almacenes as al', 'al.id_almacen', '=', 'f.id_almacen')
                ->leftjoin('tiendas as t', 't.id_tienda', '=', 'f.id_tienda')
                ->select(
                    'pv.id_venta',
                    'u.name',
                    'c.nombre_cliente',
                    'c.telefono',
                    'c.direccion',
                    'c.correo',
                    't.id_tienda as id_tienda',
                    't.nombre as nombre_tienda',
                    't.telefono as telefono_tienda',
                    't.direccion as direccion_tienda',
                    't.correo as correo_tienda',
                    'al.id_almacen',
                    'al.nombre_almacen',
                    'pv.total',
                    'pv.fecha_creacion',
                    'pv.estado_pago',
                    'pv.estatus',
                    'pv.subtotal',
                    'pv.descuento',
                    'pv.impuesto',
                    'pv.envio',
                    'pv.total',
                    't.imagen',
                    'pv.codigo_venta',
                    'pv.id_serie',
                    'pv.codigo',
                    'f.id_factura',
                    'f.codigo_factura',
                    'f.origen',
                    'f.tipo',
                    'f.id_tienda',
                    'f.codigo_factura',
                  
                    )
                    ->where('f.id_tienda', $tiendaId)
            ->where('f.tipo', '=','VENT',)
            ->get();
    }

    
     public static function Compras($IdFactura)
    {
        return DB::table('facturas as f')
            ->leftJoin('comp_pedidos as cp', fn ($join) => $join->on('cp.id_pedido', '=', 'f.origen')->on('cp.id_tienda', '=', 'f.id_tienda'))
            ->leftJoin('proveedores as p', fn ($join) => $join->on('p.id_proveedor', '=', 'f.id_cliente')->on('p.id_tienda', '=', 'f.id_tienda'))
           
            ->leftJoin('almacenes as al', fn ($join) => $join->on('al.id_almacen', '=', 'f.id_almacen')->on('al.id_tienda', '=', 'f.id_tienda'))
            ->leftjoin('tiendas as t', 't.id_tienda', '=', 'f.id_tienda')
            ->select(
                'f.codigo_factura',
                'cp.id_pedido',
                'p.id_proveedor',
                'p.nombre_proveedor',
                'p.telefono',
                'p.direccion',
                'p.correo',
                't.id_tienda as id_tienda',
                't.imagen as imagen',
                't.nombre as nombre_tienda',
                't.telefono as telefono_tienda',
                't.direccion as direccion_tienda',
                't.correo as correo_tienda',
                'al.nombre_almacen',
                'al.id_almacen',
                'f.total',
                'cp.fecha',
                'f.fecha_creacion',
                'f.moneda_operacion',
                'f.bcv_bs_por_usd',
                'f.bcv_fecha_valor',
           
                'f.descuento',
                'f.impuesto', 'f.igtf_monto', 'f.igtf_base', 'f.igtf_porcentaje',
                'f.envio',
                'f.id_factura',
               
                    'f.origen',
                    'f.tipo',
               
              
            )
            ->where('f.id_factura', $IdFactura)
            ->where('f.id_tienda', (int) session('tienda_actual'))
            ->first();
    }
   public static function FacturasCompras($tiendaId)
{
    return DB::table('facturas as f')
        ->leftJoin('comp_pedidos as cp', 'cp.id_pedido', '=', 'f.origen')
        ->leftJoin('proveedores as p', 'p.id_proveedor', '=', 'f.id_cliente')
        ->leftJoin('metodos_pagos as m', 'm.id_metodo', '=', 'cp.id_metodo')
        ->leftJoin('almacenes as al', 'al.id_almacen', '=', 'cp.id_almacen')
        // Mejor unir tiendas con la tienda de la factura
        ->leftJoin('tiendas as t', 't.id_tienda', '=', 'f.id_tienda')
        ->select(
            'f.codigo_factura',
            'cp.id_pedido',
            'p.id_proveedor',
            'p.nombre_proveedor',
            'p.telefono',
            'p.direccion',
            'p.correo',

            't.id_tienda as id_tienda',
            't.imagen as imagen',
            't.nombre as nombre_tienda',
            't.telefono as telefono_tienda',
            't.direccion as direccion_tienda',
            't.correo as correo_tienda',

            'al.nombre_almacen',
            'al.id_almacen',

            'cp.total',
            'cp.fecha',
            'cp.fecha_creacion',
            'cp.estado_pago',
            'cp.estado_recepcion',
            'cp.descuento',
            'cp.impuesto',
            'cp.envio',
            'cp.id_metodo',
            'cp.cantidad_pago',
            'cp.codigo_compra',
            'cp.id_serie',
            'cp.codigo',

            'f.id_factura',
            'f.origen',
            'f.tipo',
            'f.id_tienda'
        )
        // 🔹 Filtramos por la tienda de la FACTURA, no por la del pedido
        ->where('f.id_tienda', $tiendaId)
        ->where('f.tipo', 'COMP')
        ->get();
}

}
