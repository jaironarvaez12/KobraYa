<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Inve_MovimientosModel extends Model
{
    use HasFactory;
    protected $table = 'inve_movimientos';
    protected $primaryKey = 'id_movimiento';

    protected $fillable = [
        'id_movimiento',
        'id_articulo',
        'id_unidad',
        'total_unidad',
        'cantidad',
        'id_almacen',
        'origen',
        'tipo',
        'entrada',
        'salida',
        'estatus',
        'fecha',

            
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcioon para formateo de la fecha



    public static function HistorialArticulo($IdArticulo)
    {
        $legacy = DB::table('inve_movimientos as m')
                ->join('articulos as a', 'a.id_articulo', '=', 'm.id_articulo')
                ->select(
                    'm.id_movimiento',
                    'm.id_articulo',
                    'a.nombre_articulo',
                    'm.origen',
                    'm.tipo',
                    'm.entrada',
                    'm.salida',
                    'm.fecha'
                    )
                ->where('m.id_articulo', '=', $IdArticulo)
                ->where('a.id_tienda', (int) session('tienda_actual'));

        $auditados = DB::table('movimientos_inventario as m')
            ->join('articulos as a', 'a.id_articulo', '=', 'm.id_articulo')
            ->selectRaw('m.id_movimiento_inventario as id_movimiento, m.id_articulo, a.nombre_articulo, m.origen_id as origen, m.tipo, CASE WHEN m.direccion = ? THEN m.cantidad ELSE 0 END as entrada, CASE WHEN m.direccion = ? THEN m.cantidad ELSE 0 END as salida, m.created_at as fecha', ['ENTRADA', 'SALIDA'])
            ->where('m.id_articulo', $IdArticulo)
            ->where('m.id_tienda', (int) session('tienda_actual'));

        return $legacy->unionAll($auditados)->orderByDesc('fecha')->get();
    }

}
