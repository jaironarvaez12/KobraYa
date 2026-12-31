<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Punto_Venta_DetallesModel extends Model
{
     use HasFactory;
    protected $table = 'punto_venta_detalles';
    protected $primaryKey = 'id_venta_detalles';

    protected $fillable = [
            'id_venta_detalles',
            'id_venta',
            'id_articulo',
            'precio',
            'cantidad',
            'total',
            'fecha_creacion',
            'creado_por', 
      
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcion para formateo de la fecha

    protected static function booted(): void
    {
        static::creating(function (self $detalle) {
            $venta = Punto_VentaModel::findOrFail($detalle->id_venta);
            $detalle->costo_unitario = app(\App\Services\CostoHistoricoVenta::class)
                ->calcular($venta, (int) $detalle->id_articulo);
            $detalle->tipo_articulo = ArticulosModel::where('id_tienda', $venta->id_tienda)
                ->whereKey($detalle->id_articulo)->value('tipo_articulo') ?: 'PRODUCTO';
        });
    }



    public static function Articulos($IdVenta)
    {
        return DB::table('punto_venta_detalles as pvd')
        
                ->join('articulos as a', 'a.id_articulo', '=', 'pvd.id_articulo')
                ->join('punto_venta as pv', 'pv.id_venta', '=', 'pvd.id_venta')
               
                ->select(
                    'pvd.id_venta_detalles',
                    'pvd.id_venta',
                    'a.id_articulo',
                    'a.nombre_articulo',
                    'pvd.precio',
                    'pvd.cantidad',
                    'pvd.tipo_articulo',
                    'pv.descuento',
                    'pv.impuesto',
                    'pvd.total',
                   
                  
                    )
                ->where('pv.id_venta', '=', $IdVenta)
                ->where('pv.id_tienda', (int) session('tienda_actual'))
                ->get();
    }



    public static function GenerarAlbaran($IdVenta)
    {
        return DB::table('punto_venta_detalles as pvd')
        
                ->join('articulos as a', 'a.id_articulo', '=', 'pvd.id_articulo')
                ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
                ->join('punto_venta as pv', 'pv.id_venta', '=', 'pvd.id_venta')
                ->join('clientes as c', 'c.id_cliente', '=', 'pv.id_cliente')
                ->join('almacenes as al', 'al.id_almacen', '=', 'pv.id_almacen')
                ->join('tiendas as t', 't.id_tienda', '=', 'pv.id_tienda')
               
                ->select(
                    'pvd.id_venta_detalles',
                    'a.id_articulo',
                    'a.nombre_articulo',
                    'pvd.precio',
                    'pvd.cantidad',
                    'u.nombre_unidad',
                    'pvd.total',

                    'pv.id_venta',
                    'pv.id_serie',
                     'c.correo',
                        'c.telefono',
                           'c.direccion',
                    'c.id_cliente',
                    'c.nombre_cliente',
             
                    't.id_tienda as id_tienda',
                    't.nombre as nombre_tienda',
                    't.telefono as telefono_tienda',
                    't.direccion as direccion_tienda',
                    't.correo as correo_tienda',
                    'al.nombre_almacen',
                    'al.id_almacen',
                   
                  
                    )
                ->where('pvd.id_venta', '=', $IdVenta)
                ->where('pv.id_tienda', (int) session('tienda_actual'))
                ->get();
    }



     public static function ArticulosFacturas($IdPedido)
    {
        return DB::table('punto_venta_detalles as pvd')
        
                ->join('articulos as a', 'a.id_articulo', '=', 'pvd.id_articulo')
                ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
                ->join('punto_venta as pv', 'pv.id_venta', '=', 'pvd.id_venta')
                ->join('clientes as c', 'c.id_cliente', '=', 'pv.id_cliente')
               
                ->select(
                    'pvd.id_venta_detalles',
                    'pvd.id_venta',
                    'a.id_articulo',
                    'a.nombre_articulo',
                    'pvd.precio',
                    'pvd.cantidad',
                    'u.nombre_unidad',
                    'pvd.total',
                    'pv.fecha_creacion',
                    'c.nombre_cliente',
                    'c.id_cliente'
                   
                  
                    )
                ->whereIn('pvd.id_venta', $IdPedido)
                ->where('pv.id_tienda', (int) session('tienda_actual'))
                ->get();
    }


    public static function ArticulosFacturasAlbaranes($IdVentas)
    {
        return DB::table('punto_venta_detalles as pvd')
            ->join('articulos as a', 'a.id_articulo', '=', 'pvd.id_articulo')
            ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
            ->join('punto_venta as pv', 'pv.id_venta', '=', 'pvd.id_venta')
            ->join('clientes as c', 'c.id_cliente', '=', 'pv.id_cliente')

            // Relación con albaranes (ajusta los campos a tu modelo real)
            ->leftJoin('albaranes_ventas as al', 'al.id_venta', '=', 'pv.id_venta')
            ->leftJoin('albaranes_venta_detalles as ad', function ($q) {
                $q->on('ad.id_albaran_venta', '=', 'al.id_albaran_venta')
                ->on('ad.id_articulo', '=', 'pvd.id_articulo');
            })

            ->select(
                'pvd.id_venta_detalles',
                'pvd.id_venta',
                'a.id_articulo',
                'a.nombre_articulo',
                'pvd.precio',
                'pvd.cantidad',
                'u.nombre_unidad',
                'pvd.total',
                'pv.fecha_creacion',
                'c.nombre_cliente',
                'al.id_albaran_venta' // 👈 aquí ya llevas el albarán relacionado
            )
            ->whereIn('pvd.id_venta', $IdVentas)
            ->where('pv.id_tienda', (int) session('tienda_actual'))
            ->get();
    }
}
