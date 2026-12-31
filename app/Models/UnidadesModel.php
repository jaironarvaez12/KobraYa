<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class UnidadesModel extends Model
{
    use HasFactory;
  protected $table = 'unidades';
    protected $primaryKey = 'id_unidad';

    protected $fillable = [
        'id_unidad',
        'id_tienda',
    	'nombre_unidad',
		'abreviatura_unidad',
        'activo',
        'creado_por',
        'fecha_creacion'
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcioon para formateo de la fecha
}
