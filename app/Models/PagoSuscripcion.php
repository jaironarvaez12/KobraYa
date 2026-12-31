<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PagoSuscripcion extends Model
{
    protected $table = 'pagos_suscripciones';

    protected $fillable = [
        'suscripcion_id', 'clave_idempotencia', 'monto', 'moneda',
        'periodo_dias', 'pagado_en', 'referencia', 'notas', 'registrado_por',
    ];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2', 'pagado_en' => 'immutable_datetime'];
    }

    public function suscripcion(): BelongsTo
    {
        return $this->belongsTo(Suscripcion::class, 'suscripcion_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
