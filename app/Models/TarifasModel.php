<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class TarifasModel extends Model
{
    //
 use HasFactory;

    protected $table = 'tarifas';
    protected $primaryKey = 'id_tarifa';


    protected $fillable = 
    [
        'id_tienda',
        'id_tarifa',
        'nombre_tarifa',
        'margen',
        'redondeo',
        'ajustar',
        'menos', 
        'fecha_creacion',
        'creado_por'

    ];
    protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME
  
}
