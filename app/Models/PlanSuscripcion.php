<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanSuscripcion extends Model
{
    use HasFactory;

    protected $table = 'planes_suscripcion';

    protected $fillable = [
        'nombre', 'precio', 'moneda', 'duracion_dias', 'descripcion',
        'caracteristicas', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'caracteristicas' => 'array',
            'activo' => 'boolean',
            'es_legacy' => 'boolean',
        ];
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class, 'plan_id');
    }
}
