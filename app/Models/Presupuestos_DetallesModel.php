<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Presupuestos_DetallesModel extends Model
{
     use HasFactory;

    protected $table = 'presupuestos_detalles';
    protected $primaryKey = 'id_presupuesto_detalles';
    
    protected $fillable = 
    [
        'id_presupuesto_detalles',
        'id_presupuesto',
        'id_articulo',
        'precio',
        'cantidad',
        'total',
        'fecha_creacion',
        'creado_por', 

       
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME




      public static function Articulos($IdPresupuesto)
    {
        return DB::table('presupuestos_detalles as pd')
        
                ->join('articulos as a', 'a.id_articulo', '=', 'pd.id_articulo')
                ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
                ->join('presupuestos as p', 'p.id_presupuesto', '=', 'pd.id_presupuesto')
               
               
                ->select(
                    'pd.id_presupuesto_detalles',
                    'pd.id_presupuesto',
                    'a.id_articulo',
                    'a.nombre_articulo',
                    'pd.precio',
                    'pd.cantidad',
                    'u.nombre_unidad',
                    'pd.total',
                   
                  
                    )
                ->where('pd.id_presupuesto', '=', $IdPresupuesto)
                ->where('p.id_tienda', (int) session('tienda_actual'))
                ->get();
    }
}
