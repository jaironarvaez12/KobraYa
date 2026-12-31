<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoCajaChica extends Model
{
    public const TIPOS_ENTRADA = ['APERTURA', 'INGRESO', 'REPOSICION'];

    protected $table = 'movimientos_caja_chica';

    protected $fillable = [
        'caja_chica_id',
        'tipo',
        'fecha',
        'concepto',
        'referencia',
        'monto',
        'saldo_anterior',
        'saldo_nuevo',
        'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'monto' => 'decimal:2',
            'saldo_anterior' => 'decimal:2',
            'saldo_nuevo' => 'decimal:2',
        ];
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(CajaChica::class, 'caja_chica_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function esEntrada(): bool
    {
        return in_array($this->tipo, self::TIPOS_ENTRADA, true);
    }
}
