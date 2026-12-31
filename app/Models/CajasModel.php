<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CajasModel extends Model
{


    use HasFactory;

    protected $table = 'cajas';
    protected $primaryKey = 'id_caja';
    public $incrementing = false;
    protected $keyType = 'int';


    protected $fillable = 
    [
    
        'id_caja',
        'nombre_caja',
        'id_tienda',
        'fecha_creacion',
        'creado_por',

    ];
    protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME
        
}
