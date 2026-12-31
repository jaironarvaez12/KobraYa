<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Metodos_PagosModel extends Model
{

    use HasFactory;
    protected $table = 'metodos_pagos';
    protected $primaryKey = 'id_metodo';

    protected $fillable = [
        'id_metodo',
        'id_tienda',
        'nombre_metodo',
        'datos_pago',
        'datos_configurados',
        'cuenta_bancaria_id',
        'aplica_igtf',
        'requiere_comprobante',
        'visible_web',
        'activo',
        'fecha_creacion',
        'creado_por',
            
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcioon para formateo de la fecha

    protected function casts(): array
    {
        return [
            'requiere_comprobante' => 'boolean',
            'visible_web' => 'boolean',
            'datos_configurados' => 'array',
            'aplica_igtf' => 'boolean',
        ];
    }

    public function cuentaBancaria()
    {
        return $this->belongsTo(CuentaBancaria::class, 'cuenta_bancaria_id');
    }
  
}
