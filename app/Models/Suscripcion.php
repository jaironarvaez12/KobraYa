<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Suscripcion extends Model
{
    use HasFactory;

    public const PRUEBA = 'PRUEBA';
    public const ACTIVA = 'ACTIVA';
    public const VENCIDA = 'VENCIDA';
    public const SUSPENDIDA = 'SUSPENDIDA';
    public const CANCELADA = 'CANCELADA';

    protected $table = 'suscripciones';

    protected $fillable = [
        'id_tienda', 'plan_id', 'estado', 'estado_anterior', 'inicia_en',
        'vence_en', 'prueba_vence_en', 'ultima_renovacion_en',
        'proxima_renovacion_en', 'migrada', 'gestionada_por',
    ];

    protected function casts(): array
    {
        return [
            'inicia_en' => 'immutable_datetime',
            'vence_en' => 'immutable_datetime',
            'prueba_vence_en' => 'immutable_datetime',
            'ultima_renovacion_en' => 'immutable_datetime',
            'proxima_renovacion_en' => 'immutable_datetime',
            'migrada' => 'boolean',
        ];
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(TiendasModel::class, 'id_tienda', 'id_tienda');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanSuscripcion::class, 'plan_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoSuscripcion::class, 'suscripcion_id');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(EventoSuscripcion::class, 'suscripcion_id');
    }

    public function estaVigente(?CarbonImmutable $ahora = null): bool
    {
        $ahora ??= CarbonImmutable::now('UTC');

        return in_array($this->estado, [self::PRUEBA, self::ACTIVA], true)
            && ($this->vence_en === null || $ahora->lt($this->vence_en));
    }

    public function diasRestantes(?CarbonImmutable $ahora = null): ?int
    {
        if ($this->vence_en === null) {
            return null;
        }

        $ahora ??= CarbonImmutable::now('UTC');
        if ($ahora->gte($this->vence_en)) {
            return 0;
        }

        return (int) ceil($ahora->diffInSeconds($this->vence_en) / 86400);
    }
}
