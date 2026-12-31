<?php

namespace App\Models;


use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class PresupuestosModel extends Model
{
    
     use HasFactory;

    protected $table = 'presupuestos';
    protected $primaryKey = 'id_presupuesto';
    
    protected $fillable = 
    [
        'id_presupuesto',
        'id_tienda',
        'id_cliente',
        'id_almacen',
        'id_metodo',
        'descuento',
        'impuesto',
        'envio',
        'total',    
        'estatus',
        'fecha',
        'fecha_creacion',
        'creado_por', 
        'fecha_aprobado',
        'aprobado_por', 
        'id_serie',
        'codigo_presupuesto',
        'codigo'
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME


    public static function Presupuestos($tiendaId)
    {
        return DB::table('presupuestos as p')
        
            ->join('clientes as c', 'c.id_cliente', '=', 'p.id_cliente')
            ->join('metodos_pagos as m', 'm.id_metodo', '=', 'p.id_metodo')
            ->join('almacenes as al', 'al.id_almacen', '=', 'p.id_almacen')
            ->join('users as u', 'u.id', '=', 'p.creado_por')
            ->select(
                'p.id_presupuesto',
                'c.nombre_cliente',
                'm.nombre_metodo',
                'al.nombre_almacen',
                'p.total',
                'p.fecha',
                'p.estatus',
                'u.name'
            
              
                )
            ->where('p.id_tienda', '=', $tiendaId)
            ->get();
    }




    public static function Presupuesto($IdPresupuesto)
    {
        return DB::table('presupuestos as p')
            ->join('clientes as c', 'c.id_cliente', '=', 'p.id_cliente')
            ->join('metodos_pagos as m', 'm.id_metodo', '=', 'p.id_metodo')
            ->join('almacenes as al', 'al.id_almacen', '=', 'p.id_almacen')
            ->join('tiendas as t', 't.id_tienda', '=', 'p.id_tienda')
            ->join('empresas as e', 'e.id_empresa', '=', 't.id_empresa')
            ->select(
                'p.id_presupuesto',
                'c.id_cliente',
                'c.nombre_cliente',
                'c.telefono',
                'c.direccion',
                'c.correo',
                't.imagen',
                't.nombre as nombre_tienda',
                't.telefono as telefono_tienda',
                't.direccion as direccion_tienda',
                't.correo as correo_tienda',
                'e.razon_social',
                'e.nif as rif',
                'al.nombre_almacen',
                'al.id_almacen',
                'p.total',
                'p.fecha',
                'p.fecha_creacion',    
                'p.descuento',
                'p.impuesto',
                'p.envio',
                'p.id_metodo',
                'p.estatus',
                'p.id_serie',
                'p.codigo_presupuesto',
 
            )
            ->where('p.id_presupuesto', $IdPresupuesto)
            ->where('p.id_tienda', (int) session('tienda_actual'))
            ->first();
    }

}
