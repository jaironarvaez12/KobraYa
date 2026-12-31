<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class AlbaranesModel extends Model
{
      use HasFactory;

    protected $table = 'albaranes';
    protected $primaryKey = 'id_albaran';
    
    protected $fillable = 
    [
        'id_albaran',
        'id_pedido',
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
          return DB::table('albaranes as a')
              ->join('tiendas as t', 't.id_tienda', '=', 'a.id_tienda')
              ->join('almacenes as al', 'al.id_almacen', '=', 'a.id_almacen')
              ->join('comp_pedidos as cp', 'cp.id_pedido', '=', 'a.id_pedido')
             ->join('proveedores as p', 'p.id_proveedor', '=', 'cp.id_proveedor')
           
              ->select(
                  'a.id_albaran',
                  'a.id_pedido',
                
                  't.id_tienda',
                  'cp.id_proveedor',
                  'p.nombre_proveedor',
                  'al.nombre_almacen',
                  'al.id_almacen',
                  'a.estatus',
                  'a.fecha',
                  'a.fecha_creacion',
                  't.imagen'
                 
            
                
              )
              ->where('a.id_tienda', $IdTienda)
              ->get();
      }
      public static function Albaran($IdAlbaran)
      {
          return DB::table('albaranes as a')
              ->join('tiendas as t', 't.id_tienda', '=', 'a.id_tienda')
              ->join('comp_pedidos as cp', 'cp.id_pedido', '=', 'a.id_pedido')
              ->join('proveedores as p', 'p.id_proveedor', '=', 'cp.id_proveedor')
              ->join('almacenes as al', 'al.id_almacen', '=', 'a.id_almacen')
              ->join('metodos_pagos as m', 'm.id_metodo', '=', 'cp.id_metodo')
           
              ->select(
                  'a.id_albaran',
                  'cp.id_pedido',
                  'p.id_proveedor',
                  'p.nombre_proveedor',
                  'p.telefono',
                  'p.direccion',
                  'p.correo',
                  't.nombre as nombre_tienda',
                  't.telefono as telefono_tienda',
                  't.direccion as direccion_tienda',
                  't.correo as correo_tienda',
                  'al.nombre_almacen',
                  'al.id_almacen',
                  'a.estatus',
                  'a.fecha',
                  'a.fecha_creacion',
                  'cp.descuento',
                  'cp.impuesto',
                  'cp.envio',
                  'cp.total',
                  'cp.estado_pago',
                  'm.nombre_metodo',
                   't.imagen'
            
                
              )
              ->where('a.id_albaran', $IdAlbaran)
              ->first();
      }

}
