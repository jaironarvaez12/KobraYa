<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Facturas_DetallesModel extends Model
{
     use HasFactory;
  protected $table = 'facturas_detalles';
    protected $primaryKey = 'id_factura_detalle';

    protected $fillable = [
      
        'id_factura_detalle',
        'id_factura',
        'id_pedido',
    	'id_articulo',
    	'precio',
    	'cantidad',
    	'total',
        'creado_por',
        'fecha_creacion',

       
            
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcioon para formateo de la fecha

    protected static function booted(): void
    {
        static::creating(function (self $detalle) {
            $factura = FacturasModel::findOrFail($detalle->id_factura);
            $detalle->tipo_articulo = ArticulosModel::where('id_tienda', $factura->id_tienda)
                ->whereKey($detalle->id_articulo)->value('tipo_articulo') ?: 'PRODUCTO';
            if ($factura->tipo === 'VENT' && (int) $detalle->id_pedido > 0) {
                $detalle->tipo_articulo = DB::table('punto_venta_detalles as d')
                    ->join('punto_venta as v', 'v.id_venta', '=', 'd.id_venta')
                    ->where('v.id_tienda', $factura->id_tienda)->where('d.id_venta', $detalle->id_pedido)
                    ->where('d.id_articulo', $detalle->id_articulo)->value('d.tipo_articulo') ?: $detalle->tipo_articulo;
            }
            if ($factura->tipo === 'VENT' && (string) $factura->origen === '0') {
                $detalle->costo_unitario = app(\App\Services\CostoHistoricoVenta::class)
                    ->calcular($factura, (int) $detalle->id_articulo);
            }
        });
    }


    public static function Articulos($IdFactura)
    {
        return DB::table('facturas_detalles as fd')
        
                ->join('articulos as a', 'a.id_articulo', '=', 'fd.id_articulo')
                ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
                ->join('facturas as f', 'f.id_factura', '=', 'fd.id_factura')
               
                ->select(
                    'fd.id_factura_detalle',
                    'fd.id_pedido',
                    'a.nombre_articulo',
                    'fd.precio',
                    'fd.cantidad',
                    'u.nombre_unidad',
                    'fd.total',
                   
                  
                    )
                ->where('fd.id_factura', '=', $IdFactura)
                ->where('f.id_tienda', (int) session('tienda_actual'))
                ->get();
    }
}
