<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CajaChica extends Model
{
    protected $table = 'cajas_chicas';

    protected $fillable = [
        'id_empresa',
        'id_tienda',
        'nombre',
        'moneda',
        'saldo_actual',
        'limite_egreso',
        'activa',
        'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'saldo_actual' => 'decimal:2',
            'limite_egreso' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoCajaChica::class)->latest('fecha')->latest('id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
