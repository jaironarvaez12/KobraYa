<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoCartera extends Model
{
    protected $table = 'movimientos_cartera';

    protected $fillable = [
        'igtf_base', 'igtf_porcentaje', 'igtf_monto',
        'id_empresa', 'id_tienda', 'cuenta_cobrar_id', 'cuenta_pagar_id',
        'tipo', 'fecha', 'moneda', 'tasa_cambio', 'monto', 'saldo_anterior',
        'saldo_nuevo', 'id_metodo', 'referencia', 'observaciones',
        'movimiento_reversado_id', 'clave_idempotencia', 'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'tasa_cambio' => 'decimal:8',
            'monto' => 'decimal:2',
            'saldo_anterior' => 'decimal:2',
            'saldo_nuevo' => 'decimal:2',
        ];
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function metodoPago(): BelongsTo
    {
        return $this->belongsTo(Metodos_PagosModel::class, 'id_metodo', 'id_metodo');
    }

    public function reversado(): BelongsTo
    {
        return $this->belongsTo(self::class, 'movimiento_reversado_id');
    }
}
