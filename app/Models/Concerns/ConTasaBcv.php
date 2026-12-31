<?php

namespace App\Models\Concerns;

use App\Models\Moneda;
use App\Services\TasaBcv;
use Carbon\CarbonImmutable;

trait ConTasaBcv
{
    protected static function bootConTasaBcv(): void
    {
        static::creating(function ($documento) {
            $documento->forceFill($documento->datosCambioAlRegistrar());
        });
    }

    protected function datosCambioAlRegistrar(): array
    {
        $fecha = $this->getAttribute('fecha_emision') ?? $this->getAttribute('fecha')
            ?? $this->getAttribute('fecha_creacion') ?? now();
        // Una fecha comercial sin hora ya representa el día indicado por el usuario.
        $fecha = is_string($fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fecha)
            ? $fecha
            : CarbonImmutable::parse($fecha)->setTimezone(TasaBcv::ZONA)->toDateString();
        $bcv = app(TasaBcv::class)->vigente($fecha);
        $moneda = $this->getAttribute('moneda') ?: Moneda::where('id_tienda', $this->id_tienda)
            ->where('activo', 'SI')->where('es_principal', true)->value('abreviatura_moneda');

        return [
            'moneda_operacion' => strtoupper($moneda ?: 'VES'),
            'bcv_bs_por_usd' => $bcv?->bs_por_usd,
            'bcv_fecha_valor' => $bcv?->fecha_valor,
        ];
    }
}
