<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Albaranes_Ventas_DetallesModel extends Model
{
     use HasFactory;

    protected $table = 'albaranes_venta_detalles';
    protected $primaryKey = 'id_albaran_detalles';
    
    protected $fillable = 
    [
        'id_albaran_detalles',
        'id_albaran_venta',
        'id_articulo',
        'cantidad',
        'fecha',
        'fecha_creacion',
        'creado_por', 
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME



        public static function Articulos($IdAlbaran)
    {
        return DB::table('albaranes_venta_detalles as ad')
        
                ->join('articulos as a', 'a.id_articulo', '=', 'ad.id_articulo')
                ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
                ->join('albaranes_ventas as al', 'al.id_albaran_venta', '=', 'ad.id_albaran_venta')
                ->join('punto_venta as pv', 'pv.id_venta', '=', 'al.id_venta')
                ->join('punto_venta_detalles as pvd', 'pvd.id_venta', '=', 'pv.id_venta')
                
              
               
                ->select(
                    'ad.id_albaran_detalles',
                    'ad.id_albaran_venta',
                    'a.id_articulo',
                    'a.nombre_articulo',
                    'ad.cantidad',
                    'u.nombre_unidad',
                    'al.id_almacen',
                    'pvd.precio',
                    'pvd.total',
       
                   
                  
                    )
                ->where('ad.id_albaran_venta', '=',$IdAlbaran)
                ->get();
    }

}
