<?php

namespace App\Models;


use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompPedidos_DetallesModel extends Model
{
     use HasFactory;

    protected $table = 'comp_pedidos_detalles';
    protected $primaryKey = 'id_pedido_detalles';
    
    protected $fillable = 
    [
        'id_pedido_detalles',
        'id_pedido',
        'id_articulo',
        'precio',
        'cantidad',
        'total',
        'fecha_creacion',
        'creado_por', 

       
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME

    protected static function booted(): void
    {
        static::creating(function (self $d) {
            if (ArticulosModel::whereKey($d->id_articulo)->value('tipo_articulo') === 'COMPUESTO') {
                throw \Illuminate\Validation\ValidationException::withMessages(['articulos' => 'Compra los componentes físicos del kit; el kit no tiene inventario propio.']);
            }
        });
    }



    public static function Articulos($IdPedido)
    {
        return DB::table('comp_pedidos_detalles as cpd')
        
                ->join('articulos as a', 'a.id_articulo', '=', 'cpd.id_articulo')
                ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
                ->join('comp_pedidos as cp', 'cp.id_pedido', '=', 'cpd.id_pedido')
               
                ->select(
                    'cpd.id_pedido_detalles',
                    'cpd.id_pedido',
                    
                    'a.id_articulo',
                    'a.nombre_articulo',
                    'cpd.precio',
                    'cpd.cantidad',
                    'u.nombre_unidad',
                    'cpd.total',
                   
                  
                    )
                ->where('cpd.id_pedido', '=', $IdPedido)
                ->where('cp.id_tienda', (int) session('tienda_actual'))
                ->get();
    }





    public static function GenerarAlbaran($IdPedido)
    {
        return DB::table('comp_pedidos_detalles as cpd')
        
                ->join('articulos as a', 'a.id_articulo', '=', 'cpd.id_articulo')
                ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
                ->join('comp_pedidos as cp', 'cp.id_pedido', '=', 'cpd.id_pedido')
                ->join('proveedores as p', 'p.id_proveedor', '=', 'cp.id_proveedor')
                ->join('almacenes as al', 'al.id_almacen', '=', 'cp.id_almacen')
                ->join('tiendas as t', 't.id_tienda', '=', 'cp.id_tienda')
               
                ->select(
                    'cpd.id_pedido_detalles',
                    'a.id_articulo',
                    'a.nombre_articulo',
                    'cpd.precio',
                    'cpd.cantidad',
                    'u.nombre_unidad',
                    'cpd.total',

                    'cp.id_pedido',
                    'cp.id_serie',
                     'p.correo',
                        'p.telefono',
                           'p.direccion',
                    'p.id_proveedor',
                    'p.nombre_proveedor',
             
                    't.id_tienda as id_tienda',
                    't.nombre as nombre_tienda',
                    't.telefono as telefono_tienda',
                    't.direccion as direccion_tienda',
                    't.correo as correo_tienda',
                    'al.nombre_almacen',
                    'al.id_almacen',
                   
                  
                    )
                ->where('cpd.id_pedido', '=', $IdPedido)
                ->where('cp.id_tienda', (int) session('tienda_actual'))
                ->get();
    }







     public static function ArticulosFacturas($IdPedido)
    {
        return DB::table('comp_pedidos_detalles as cpd')
        
                ->join('articulos as a', 'a.id_articulo', '=', 'cpd.id_articulo')
                ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
                ->join('comp_pedidos as cp', 'cp.id_pedido', '=', 'cpd.id_pedido')
                ->join('proveedores as p', 'p.id_proveedor', '=', 'cp.id_proveedor')
               
                ->select(
                    'cpd.id_pedido_detalles',
                    'cpd.id_pedido',
                    'a.id_articulo',
                    'a.nombre_articulo',
                    'cpd.precio',
                    'cpd.cantidad',
                    'u.nombre_unidad',
                    'cpd.total',
                    'cp.fecha_creacion',
                    'p.nombre_proveedor'
                   
                  
                    )
                ->whereIn('cpd.id_pedido', $IdPedido)
                ->where('cp.id_tienda', (int) session('tienda_actual'))
                ->get();
    }
    public static function ArticulosFacturasAlbaranes($idsPedidos)
    {
        return DB::table('comp_pedidos_detalles as cpd')
            ->join('articulos as a', 'a.id_articulo', '=', 'cpd.id_articulo')
            ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
            ->join('comp_pedidos as cp', 'cp.id_pedido', '=', 'cpd.id_pedido')
            ->join('proveedores as p', 'p.id_proveedor', '=', 'cp.id_proveedor')

            // Relación con albaranes (ajusta los campos a tu modelo real)
            ->leftJoin('albaranes as al', 'al.id_pedido', '=', 'cp.id_pedido')
            ->leftJoin('albaranes_detalles as ad', function ($q) {
                $q->on('ad.id_albaran', '=', 'al.id_albaran')
                ->on('ad.id_articulo', '=', 'cpd.id_articulo');
            })

            ->select(
                'cpd.id_pedido_detalles',
                'cpd.id_pedido',
                'a.id_articulo',
                'a.nombre_articulo',
                'cpd.precio',
                'cpd.cantidad',
                'u.nombre_unidad',
                'cpd.total',
                'cp.fecha_creacion',
                'p.nombre_proveedor',
                'al.id_albaran' // 👈 aquí ya llevas el albarán relacionado
            )
            ->whereIn('cpd.id_pedido', $idsPedidos)
            ->where('cp.id_tienda', (int) session('tienda_actual'))
            ->get();
    }
}
