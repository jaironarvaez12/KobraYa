<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperacionCashea extends Model
{
    public const ESTADOS = ['PENDIENTE' => 'Pendiente', 'APROBADA' => 'Aprobada', 'RECHAZADA' => 'Rechazada', 'CANCELADA' => 'Cancelada'];
    protected $table = 'operaciones_cashea';
    protected $guarded = ['id'];
    protected $hidden = ['snapshot', 'huella', 'clave_idempotencia'];

    protected function casts(): array
    {
        return ['simulada' => 'boolean', 'monto_total' => 'decimal:2', 'monto_inicial' => 'decimal:2',
            'monto_financiado' => 'decimal:2', 'tasa_bcv' => 'decimal:8', 'fecha_tasa_bcv' => 'date',
            'snapshot' => 'encrypted:array', 'resuelta_at' => 'datetime', 'version' => 'integer'];
    }
}
