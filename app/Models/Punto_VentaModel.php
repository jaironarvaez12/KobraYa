<?php

namespace App\Models;

use App\Models\Concerns\ConTasaBcv;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Punto_VentaModel extends Model
{
     use HasFactory;
    use ConTasaBcv;
    protected $table = 'punto_venta';
    protected $primaryKey = 'id_venta';

    protected $fillable = [
        'igtf_base', 'igtf_porcentaje', 'igtf_monto',
        'id_venta',
        'id_tienda',
        'cliente_ocasional',
    	'id_cliente',
    	'id_almacen',
    	'subtotal',
        'descuento',
        'impuesto',
        'envio',
        'total',
        'estado_pago',
        'total_pagado',
        'por_pagar',
        'estatus',
        'fecha_creacion',
        'creado_por',
        'id_serie',
        'codigo_venta',
        'codigo',
        'id_caja',
        'id_historial_caja',
        'cambio',
      
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcion para formateo de la fecha

    public static function Pedidos($tiendaId)
    {
        return DB::table('punto_venta as pv')
        
                ->join('users as u', 'u.id', '=', 'pv.creado_por')
                ->join('clientes as c', 'c.id_cliente', '=', 'pv.id_cliente')
                ->join('almacenes as al', 'al.id_almacen', '=', 'pv.id_almacen')
                ->select(
                    'pv.id_venta',
                    'u.name',
                    'c.id_cliente',
                    DB::raw("COALESCE(NULLIF(pv.cliente_ocasional, ''), c.nombre_cliente) as nombre_cliente"),
                    'al.nombre_almacen',
                    'pv.total',
                    'pv.fecha_creacion',
                    'pv.moneda_operacion',
                    'pv.bcv_bs_por_usd',
                    'pv.bcv_fecha_valor',
                    'pv.estatus',
                    'pv.estado_pago',
                  
                    )
                ->selectSub(DespachoVenta::query()->selectRaw('count(*)')
                    ->whereColumn('despachos_venta.id_venta', 'pv.id_venta')
                    ->whereColumn('despachos_venta.id_tienda', 'pv.id_tienda'), 'despachos_count')
                ->where('pv.id_tienda', '=', $tiendaId)
                ->get();
    }
    public static function Pedido($IdVenta)
    {
        return DB::table('punto_venta as pv')
        
                ->join('users as u', 'u.id', '=', 'pv.creado_por')
                ->join('clientes as c', 'c.id_cliente', '=', 'pv.id_cliente')
                ->join('almacenes as al', 'al.id_almacen', '=', 'pv.id_almacen')
                ->join('tiendas as t', 't.id_tienda', '=', 'pv.id_tienda')
                ->join('empresas as e', 'e.id_empresa', '=', 't.id_empresa')
                ->select(
                    'pv.id_venta',
                    'u.name',
                    'c.id_cliente',
                    DB::raw("COALESCE(NULLIF(pv.cliente_ocasional, ''), c.nombre_cliente) as nombre_cliente"),
                    'c.telefono',
                    'c.direccion',
                    'c.correo',
                    't.id_tienda as id_tienda',
                    't.nombre as nombre_tienda',
                    't.telefono as telefono_tienda',
                    't.direccion as direccion_tienda',
                    't.correo as correo_tienda',
                    'e.razon_social',
                    'e.nif as rif',
                    'al.id_almacen',
                    'al.nombre_almacen',
                    'pv.total',
                    'pv.fecha_creacion',
                    'pv.moneda_operacion',
                    'pv.bcv_bs_por_usd',
                    'pv.bcv_fecha_valor',
                    'pv.estado_pago',
                    'pv.estatus',
                    'pv.subtotal',
                    'pv.descuento',
                    'pv.impuesto', 'pv.igtf_monto', 'pv.igtf_base', 'pv.igtf_porcentaje',
                    'pv.envio',
                    'pv.total',
                    't.imagen',
                    'pv.codigo_venta',
                    'pv.id_serie',
                    'pv.codigo',
                    'pv.cambio',
                    'pv.total_pagado',
                    'pv.por_pagar'
                  
                    )
                ->where('pv.id_venta', '=', $IdVenta)
                ->where('pv.id_tienda', (int) session('tienda_actual'))
                ->first();
    }

    public static function UltimosPedidos($tiendaId)
    {
        return DB::table('punto_venta as pv')
            ->join('users as u', 'u.id', '=', 'pv.creado_por')
            ->join('clientes as c', 'c.id_cliente', '=', 'pv.id_cliente')
            ->join('almacenes as al', 'al.id_almacen', '=', 'pv.id_almacen')
            ->select(
                'pv.id_venta',
                'u.name',
                'c.nombre_cliente',
                'al.nombre_almacen',
                'pv.total',
                'pv.fecha_creacion',
                'pv.estatus',
                'pv.estado_pago'
            )
            ->where('pv.id_tienda', $tiendaId)
            ->orderby('pv.fecha_creacion','desc') // últimos primero
            ->limit(10)                    // por defecto 10
            ->get();
    }
    public static function Totales($historial)
{
    // 1) Total de ventas (cabecera)
    $cab = DB::table('punto_venta as pv')
        ->where('pv.id_historial_caja', $historial)
        ->where('pv.id_tienda', (int) session('tienda_actual'))
        ->selectRaw('COALESCE(SUM(pv.total),0) AS total_ventas, COUNT(*) AS n_ventas')
        // ->where('pv.estatus', 'PAGADA') // opcional si filtras ventas válidas
        ->first();

    // 2) Totales por método de pago (detalles)
    $metodos = DB::table('punto_venta_detalles_pagos as pg')
        ->join('punto_venta as pv', 'pv.id_venta', '=', 'pg.id_venta')              // <-- fix del join
        ->join('metodos_pagos as m', 'm.id_metodo', '=', 'pg.id_metodo')
        ->where('pv.id_historial_caja', $historial)
        ->where('pv.id_tienda', (int) session('tienda_actual'))
        // ->where('pv.estatus', 'PAGADA') // opcional
        ->groupBy('pg.id_metodo', 'm.nombre_metodo')
        ->select(
            'pg.id_metodo',
            'm.nombre_metodo as metodo',                                           // ajusta si tu columna se llama distinto
            DB::raw('COALESCE(SUM(pg.cantidad),0) as total')                           // ajusta si tu importe se llama distinto
        )
        ->get();

    // 3) Totales derivados
    $totalPagos = (float) $metodos->sum('total');

    // 4) Estructura de retorno lista para el controlador/vista
    return (object) [
        'total_ventas' => (float) ($cab->total_ventas ?? 0),
        'n_ventas'     => (int)   ($cab->n_ventas ?? 0),
        'total_pagos'  => $totalPagos,
        'metodos'      => $metodos,                       // [{id_metodo, metodo, total}, ...]
        'mapa'         => $metodos->pluck('total','metodo'), // ['efectivo'=>123.45, 'tarjeta'=>67.00, ...]
    ];
}

   public static function VentasCaja($id_historial_caja)
    {
        return DB::table('punto_venta as pv')
            ->join('users as u', 'u.id', '=', 'pv.creado_por')
            ->join('clientes as c', 'c.id_cliente', '=', 'pv.id_cliente')
           
        
            ->select(
                'pv.id_venta',
                'u.name',
                'c.nombre_cliente',
                'pv.total',
                'pv.fecha_creacion',
              
            )
            ->where('pv.id_historial_caja', $id_historial_caja)
            ->where('pv.id_tienda', (int) session('tienda_actual'))
            ->orderby('pv.fecha_creacion','desc') // últimos primero
       
            ->get();
    }
    public static function UltimosPedidosUsuario($tiendaId,$Idusuario)
    {
        return DB::table('punto_venta as pv')
            ->join('users as u', 'u.id', '=', 'pv.creado_por')
            ->join('clientes as c', 'c.id_cliente', '=', 'pv.id_cliente')
            ->join('almacenes as al', 'al.id_almacen', '=', 'pv.id_almacen')
            ->select(
                'pv.id_venta',
                'u.name',
                'c.nombre_cliente',
                'al.nombre_almacen',
                'pv.total',
                'pv.fecha_creacion',
                'pv.estatus',
                'pv.estado_pago'
            )
            ->where('pv.id_tienda', $tiendaId)
            ->where('pv.creado_por',$Idusuario)
            ->orderby('pv.fecha_creacion','desc') // últimos primero
            ->limit(10)                    // por defecto 10
            ->get();
    }
}
