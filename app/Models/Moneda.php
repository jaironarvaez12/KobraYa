<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Moneda extends Model
{
    protected $table = 'monedas';

    protected $primaryKey = 'id_moneda';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id_moneda',
        'id_tienda',
        'nombre_moneda',
        'abreviatura_moneda',
        'simbolo_moneda',
        'tasa_cambio',
        'es_principal',
        'decimales',
        'activo',
        'fecha_creacion',
        'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'tasa_cambio' => 'decimal:8',
            'es_principal' => 'boolean',
            'decimales' => 'integer',
            'fecha_creacion' => 'datetime',
        ];
    }
}
