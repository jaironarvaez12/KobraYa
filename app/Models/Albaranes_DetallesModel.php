<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Albaranes_DetallesModel extends Model
{
      use HasFactory;

    protected $table = 'albaranes_detalles';
    protected $primaryKey = 'id_albaran_detalles';
    
    protected $fillable = 
    [
        'id_albaran_detalles',
        'id_albaran',
        'id_articulo',
        'cantidad',
        'fecha',
        'fecha_creacion',
        'creado_por', 
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME


      public static function Articulos($IdAlbaran)
    {
        return DB::table('albaranes_detalles as ad')
        
                ->join('articulos as a', 'a.id_articulo', '=', 'ad.id_articulo')
                ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
                ->join('albaranes as al', 'al.id_albaran', '=', 'ad.id_albaran')
                ->join('comp_pedidos as cp', 'cp.id_pedido', '=', 'al.id_pedido')
                ->join('comp_pedidos_detalles as cpd', 'cpd.id_pedido', '=', 'cp.id_pedido')
                
              
               
                ->select(
                    'ad.id_albaran_detalles',
                    'ad.id_albaran',
                    'a.id_articulo',
                    'a.nombre_articulo',
                    'ad.cantidad',
                    'u.nombre_unidad',
                    'al.id_almacen',
                    'cpd.precio',
                    'cpd.total',
       
                   
                  
                    )
                ->where('ad.id_albaran', '=',$IdAlbaran)
                ->get();
    }
    
}
