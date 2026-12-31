<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Albaranes_VentasModel extends Model
{
      use HasFactory;

    protected $table = 'albaranes_ventas';
    protected $primaryKey = 'id_albaran_venta';
    
    protected $fillable = 
    [
        'id_albaran_venta',
        'id_venta',
        'id_tienda',
        'id_almacen',
        'estatus',
        'fecha',
        'fecha_creacion',
        'creado_por', 
        'codigo_albaran',
        'codigo'
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME


       public static function Albaranes($IdTienda)
      {
          return DB::table('albaranes_ventas as a')
              ->join('tiendas as t', 't.id_tienda', '=', 'a.id_tienda')
              ->join('almacenes as al', 'al.id_almacen', '=', 'a.id_almacen')
              ->join('punto_venta as pv', 'pv.id_venta', '=', 'a.id_venta')
              ->join('clientes as c', 'c.id_cliente', '=', 'pv.id_cliente')
  
           
              ->select(
                  'a.id_albaran_venta',
                  'a.id_venta',
                
                  't.id_tienda',
       
                  'al.nombre_almacen',
                  'al.id_almacen',
                  'a.estatus',
                  'a.fecha',
                  'a.fecha_creacion',
                  't.imagen',
                  'c.id_cliente',
                  'c.nombre_cliente'
                 
            
                
              )
              ->where('a.id_tienda', $IdTienda)
              ->get();
      }




     public static function Albaran($IdAlbaran)
      {
          return DB::table('albaranes_ventas as a')
              ->join('tiendas as t', 't.id_tienda', '=', 'a.id_tienda')
              ->join('punto_venta as pv', 'pv.id_venta', '=', 'a.id_venta')
              ->join('clientes as c', 'c.id_cliente', '=', 'pv.id_cliente')
              ->join('almacenes as al', 'al.id_almacen', '=', 'a.id_almacen')
            
           
              ->select(
                  'a.id_albaran_venta',
                  'pv.id_venta',
                  'c.id_cliente',
                  'c.nombre_cliente',
                  'c.telefono',
                  'c.direccion',
                  'c.correo',
                  't.nombre as nombre_tienda',
                  't.telefono as telefono_tienda',
                  't.direccion as direccion_tienda',
                  't.correo as correo_tienda',
                  'al.nombre_almacen',
                  'al.id_almacen',
                  'a.estatus',
                  'a.fecha',
                  'a.fecha_creacion',
                  'pv.descuento',
                  'pv.impuesto',
                  'pv.envio',
                  'pv.total',
                  'pv.estado_pago',
              
                   't.imagen'
            
                
              )
              ->where('a.id_albaran_venta', $IdAlbaran)
              ->first();
      }
}
