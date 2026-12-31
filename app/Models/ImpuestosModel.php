<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class ImpuestosModel extends Model
{
    use HasFactory;
    protected $table = 'impuestos';
    protected $primaryKey = 'id_impuesto';

    protected $fillable = [
        'id_tienda',
        'id_impuesto',
    	'nombre_impuesto',
    	'porcentaje',
        'creado_por',
        'fecha_creacion'
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcioon para formateo de la fecha
}
