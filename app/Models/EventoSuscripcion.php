<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventoSuscripcion extends Model
{
    protected $table = 'eventos_suscripcion';

    protected $fillable = [
        'suscripcion_id', 'id_tienda', 'tipo', 'estado_anterior', 'estado_nuevo',
        'datos_anteriores', 'datos_nuevos', 'realizado_por', 'ip',
    ];

    protected function casts(): array
    {
        return ['datos_anteriores' => 'array', 'datos_nuevos' => 'array'];
    }

    public function suscripcion(): BelongsTo
    {
        return $this->belongsTo(Suscripcion::class, 'suscripcion_id');
    }

    public function realizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'realizado_por');
    }
}
