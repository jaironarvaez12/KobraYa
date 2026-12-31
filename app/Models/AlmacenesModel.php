<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class AlmacenesModel extends Model
{
   use HasFactory;

    protected $table = 'almacenes';
    protected $primaryKey = 'id_almacen';
   public $incrementing = false;
   protected $keyType = 'int';

    protected $fillable = 
    [
        'id_almacen',    
        'id_tienda',    
        'nombre_almacen',
        'direccion',
        'direccion_2',
        'codigo_postal',
        'poblacion',
        'provincia',
        'correo',
        'telefono',
        'telefono_2',
        'creado_por' ,
        'fecha_creacion',
        'imagen'
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME
}
