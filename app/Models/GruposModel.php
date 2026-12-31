<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class GruposModel extends Model
{
   use HasFactory;

    protected $table = 'grupos_clientes';
    protected $primaryKey = 'id_grupo_cliente';


    protected $fillable = 
    [
        'id_tienda',
        'id_grupo_cliente',
        'nombre_grupo',
        'fecha_creacion',
        'creado_por'

    ];
    protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME
}
