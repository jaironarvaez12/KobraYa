<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class ProveedoresModel extends Model
{
      use HasFactory;

    protected $table = 'proveedores';
    protected $primaryKey = 'id_proveedor';
    
    protected $fillable = 
    [
        'id_proveedor',    
        'id_tienda',    
        'nombre_proveedor',
        'dni',
        'correo',
        'direccion',
        'telefono',
        'pais',
        'ciudad',
        'creado_por' ,
        'fecha_creacion',
        'activo',


        'id_documento',
        'tipo',
        'id_serie',
        'id_metodo',
        'regimen',
        'retencion',
        'telefono2', 
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME
}
