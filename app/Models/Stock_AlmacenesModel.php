<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Stock_AlmacenesModel extends Model
{
     use HasFactory;
    protected $table = 'stock_almacenes';

    protected $fillable = [
        'id_articulo',
    	'id_almacen',
    	'stock_actual',
        'creado_por',
        'fecha_creacion',
      
    	
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcion para formateo de la fecha


    public static function Articulo($IdArticulo)
    {
        return DB::table('stock_almacenes as sa')
            ->join('almacenes as al', 'al.id_almacen', '=', 'sa.id_almacen')
                ->select(
                   
                    'al.id_almacen',
                    'sa.stock_actual',
                    'al.nombre_almacen',
                    )
                ->where('sa.id_articulo', '=', $IdArticulo)
                ->where('al.id_tienda', (int) session('tienda_actual'))
                ->get();
    }



     public static function ArticuloPorId($IdArticulo,$Almacen)
    {
        $reservas = DB::table('reservas_inventario')
            ->where('id_tienda', (int) session('tienda_actual'))->where('id_almacen', $Almacen)
            ->where('estado', 'ACTIVA')->where('vence_en', '>', now())
            ->selectRaw('id_articulo, SUM(cantidad) as reservado')->groupBy('id_articulo');

        return DB::table('stock_almacenes as sa')
            ->join('almacenes as al', 'al.id_almacen', '=', 'sa.id_almacen')
            ->join('articulos as a', 'a.id_articulo', '=', 'sa.id_articulo')
            ->leftJoinSub($reservas, 'r', fn ($join) => $join->on('r.id_articulo', '=', 'a.id_articulo'))
                ->select(
                   
                    'sa.stock_actual',
                    'al.nombre_almacen',
                    'a.nombre_articulo as nombre',
                    'a.id_articulo as id',
                    'a.precio',
                    )
                ->selectRaw('COALESCE(r.reservado, 0) as stock_reservado, (sa.stock_actual - COALESCE(r.reservado, 0)) as stock_disponible')
                ->where('sa.id_articulo', '=', $IdArticulo)
                ->where('sa.id_almacen', '=', $Almacen)
                ->where('al.id_tienda', (int) session('tienda_actual'))
                ->where('a.id_tienda', (int) session('tienda_actual'))
                  ->where('sa.stock_actual', '>', 0) // ⬅️ clave: solo con stock
                ->first();
    }
}
