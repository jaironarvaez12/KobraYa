<?php

namespace App\Models;

use App\Models\Concerns\ConTasaBcv;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class CompPedidosModel extends Model
{

     use HasFactory;
    use ConTasaBcv;

    protected $table = 'comp_pedidos';
    protected $primaryKey = 'id_pedido';
    
    protected $fillable = 
    [
        'id_pedido',
        'id_tienda',
        'id_proveedor',
        'id_almacen',
        'id_metodo',
        'descuento',
        'impuesto',
        'envio',
        'total',
        'cantidad_pago',
        'estado_pago',
        'estado_recepcion',
        'fecha',
        'fecha_creacion',
        'creado_por', 
        'id_serie',
        'codigo_compra',
        'codigo'
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME

    public static function Pedidos($tiendaId)
    {
        return DB::table('comp_pedidos as cp')
        
                ->join('proveedores as p', 'p.id_proveedor', '=', 'cp.id_proveedor')
                ->join('metodos_pagos as m', 'm.id_metodo', '=', 'cp.id_metodo')
                ->join('almacenes as al', 'al.id_almacen', '=', 'cp.id_almacen')
                ->select(
                    'cp.id_pedido',
                    'p.id_proveedor',
                    'p.nombre_proveedor',
                    'm.nombre_metodo',
                    'al.nombre_almacen',
                    'cp.total',
                    'cp.moneda_operacion',
                    'cp.fecha',
                    'cp.estado_pago',
                    'cp.estado_recepcion',
                  
                    )
                ->where('cp.id_tienda', '=', $tiendaId)
                ->get();
    }


    public static function Pedido($IdPedido)
{
    return DB::table('comp_pedidos as cp')
        ->join('proveedores as p', 'p.id_proveedor', '=', 'cp.id_proveedor')
        ->join('metodos_pagos as m', 'm.id_metodo', '=', 'cp.id_metodo')
        ->join('almacenes as al', 'al.id_almacen', '=', 'cp.id_almacen')
        ->join('tiendas as t', 't.id_tienda', '=', 'cp.id_tienda')
        ->join('empresas as e', 'e.id_empresa', '=', 't.id_empresa')
        ->select(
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
            'e.razon_social',
            'e.nif as rif',
            'al.nombre_almacen',
            'al.id_almacen',
            'cp.total',
            'cp.fecha',
            'cp.fecha_creacion',
            'cp.moneda_operacion',
            'cp.bcv_bs_por_usd',
            'cp.bcv_fecha_valor',
            'cp.estado_pago',
            'cp.estado_recepcion',
            'cp.descuento',
            'cp.impuesto',
            'cp.envio',
            'cp.id_metodo',
            'cp.cantidad_pago',
            'cp.codigo_compra',
            'cp.id_serie',
            'cp.codigo_compra',
            'cp.codigo'
        )
        ->where('cp.id_pedido', $IdPedido)
        ->where('cp.id_tienda', (int) session('tienda_actual'))
        ->first();
}



    public static function UltimosPedidos($tiendaId)
    {
        return DB::table('comp_pedidos as cp')
        
                ->join('proveedores as p', 'p.id_proveedor', '=', 'cp.id_proveedor')
                ->join('metodos_pagos as m', 'm.id_metodo', '=', 'cp.id_metodo')
                ->join('almacenes as al', 'al.id_almacen', '=', 'cp.id_almacen')
                ->select(
                    'cp.id_pedido',
                    'p.nombre_proveedor',
                    'm.nombre_metodo',
                    'al.nombre_almacen',
                    'cp.total',
                    'cp.fecha',
                    'cp.estado_pago',
                    'cp.estado_recepcion',
                  
                    )
                ->where('cp.id_tienda', '=', $tiendaId)
                ->orderby('cp.fecha_creacion','desc') // últimos primero
                ->limit(10)    
                ->get();
    }




     public static function Metodos($pedidos)
    {
        return DB::table('comp_pedidos as cp')
        
               
                ->join('metodos_pagos as m', 'm.id_metodo', '=', 'cp.id_metodo')
          
                ->select(
                    'cp.id_pedido',
                    'cp.id_metodo',
                    'cp.cantidad_pago',
                    'm.nombre_metodo',
                  
                    )
                ->wherein('cp.id_pedido',  $pedidos)
                ->where('cp.id_tienda', (int) session('tienda_actual'))
              
                ->get();
    }
public static function UltimosPedidosUsuarios($tiendaId,$IdUsuario)
    {
        return DB::table('comp_pedidos as cp')
        
                ->join('proveedores as p', 'p.id_proveedor', '=', 'cp.id_proveedor')
                ->join('metodos_pagos as m', 'm.id_metodo', '=', 'cp.id_metodo')
                ->join('almacenes as al', 'al.id_almacen', '=', 'cp.id_almacen')
                ->select(
                    'cp.id_pedido',
                    'p.nombre_proveedor',
                    'm.nombre_metodo',
                    'al.nombre_almacen',
                    'cp.total',
                    'cp.fecha',
                    'cp.estado_pago',
                    'cp.estado_recepcion',
                  
                    )
                ->where('cp.id_tienda', '=', $tiendaId)
                ->where('cp.creado_por', '=', $IdUsuario)
                ->orderby('cp.fecha_creacion','desc') // últimos primero
                ->limit(10)    
                ->get();
    }
}
