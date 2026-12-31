<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Historial_CajasModel extends Model
{

    use HasFactory;

    protected $table = 'historial_cajas';
    protected $primaryKey = 'id_historial_caja';

    // 👇 CLAVE: el ID lo manejas tú, NO la BD
    public $incrementing = false;
    protected $keyType   = 'int';

 

    protected $fillable = [
        'id_historial_caja',
        'id_caja',
        'estatus',
        'dinero_remanente',
        'efectivo_teorico',
        'efectivo_recuento',
        'efectivo_remanente',
        'efectivo_retirado',
        'total_tarjeta',
        'fecha_creacion',
        'creado_por',
        'total_efectivo',
        'total_otros',
        'total_ventas',
        'total_contado',
        'diferencia',
        'moneda_apertura',
        'fondos_apertura',
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para DATETIME

    protected function casts(): array
    {
        return ['resumen_cierre' => 'array', 'fondos_apertura' => 'array', 'cerrada_en' => 'datetime', 'revisada_en' => 'datetime'];
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(CajasModel::class, 'id_caja', 'id_caja');
    }


public static function HistorialCajas($IdTienda)
{
    return DB::table('historial_cajas as hc')
     
        ->join('users as u', 'u.id', '=', 'hc.creado_por')
        ->join('cajas as c', 'c.id_caja', '=', 'hc.id_caja')
      
        ->select(
            'hc.id_historial_caja',
            'hc.id_caja',
            'u.name',
       
            'hc.total_ventas as total',
            'hc.fecha_creacion',
            'hc.estatus',
            'hc.updated_at'
        )
        ->where('c.id_tienda', $IdTienda)
        ->groupBy(
            'hc.id_historial_caja',
            'hc.id_caja',
            'u.name',
          
            'hc.total_ventas',
            'hc.fecha_creacion',
            'hc.estatus',
            'hc.updated_at'
        )
        ->orderBy('hc.fecha_creacion', 'desc')
        ->get();
}
}
