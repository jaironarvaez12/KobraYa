<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CuentaPagar extends Model
{
    protected $table = 'cuentas_pagar';

    protected $fillable = [
        'id_empresa', 'id_tienda', 'id_proveedor', 'origen_tipo', 'origen_id',
        'numero_documento', 'fecha_emision', 'fecha_vencimiento', 'moneda',
        'tasa_cambio', 'monto_original', 'saldo', 'estado', 'descripcion', 'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
            'tasa_cambio' => 'decimal:8',
            'monto_original' => 'decimal:2',
            'saldo' => 'decimal:2',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(ProveedoresModel::class, 'id_proveedor', 'id_proveedor');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoCartera::class, 'cuenta_pagar_id')->orderByDesc('fecha');
    }

    public function getEstaVencidaAttribute(): bool
    {
        return (float) $this->saldo > 0 && $this->fecha_vencimiento->toDateString() < now('America/Caracas')->toDateString();
    }
}
