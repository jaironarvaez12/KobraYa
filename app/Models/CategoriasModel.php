<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class CategoriasModel extends Model
{
    use HasFactory;
    protected $table = 'categorias';
    protected $primaryKey = 'id_categoria';

    protected $fillable = [
        'id_categoria',
        'id_tienda',
    	'nombre_categoria',
        'creado_por',
        'fecha_creacion'
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcioon para formateo de la fecha
}
