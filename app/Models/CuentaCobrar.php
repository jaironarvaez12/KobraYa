<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CuentaCobrar extends Model
{
    protected $table = 'cuentas_cobrar';

    protected $fillable = [
        'id_empresa', 'id_tienda', 'id_cliente', 'origen_tipo', 'origen_id',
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

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(ClientesModel::class, 'id_cliente', 'id_cliente');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoCartera::class, 'cuenta_cobrar_id')->orderByDesc('fecha');
    }

    public function getEstaVencidaAttribute(): bool
    {
        return (float) $this->saldo > 0 && $this->fecha_vencimiento->toDateString() < now('America/Caracas')->toDateString();
    }
}
