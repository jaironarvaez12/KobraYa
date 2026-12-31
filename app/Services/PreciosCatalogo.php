<?php

namespace App\Services;

use App\Models\Moneda;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PreciosCatalogo
{
    private const CAMPOS = ['precio', 'precio_compra', 'tarifa_publico', 'tarifa_distribuidor', 'tarifa_cliente'];

    public function __construct(private readonly TasaBcv $bcv) {}

    public function principal(int $tiendaId): string
    {
        return Moneda::where('id_tienda', $tiendaId)->where('activo', 'SI')
            ->where('es_principal', true)->value('abreviatura_moneda') ?: 'VES';
    }

    public function base(int $tiendaId): string
    {
        return DB::table('tiendas')->where('id_tienda', $tiendaId)->value('moneda_catalogo')
            ?: $this->principal($tiendaId);
    }

    public function factor(string $desde, string $hasta): ?float
    {
        if ($desde === $hasta) {
            return 1.0;
        }

        if (! in_array($desde, ['VES', 'USD'], true) || ! in_array($hasta, ['VES', 'USD'], true)) {
            return null;
        }

        $tasa = (float) ($this->bcv->vigente()?->bs_por_usd ?? 0);
        return $tasa > 0 ? ($desde === 'USD' ? $tasa : 1 / $tasa) : null;
    }

    public function paraOperacion(int $tiendaId, ?string $destino = null): float
    {
        return $this->factor($this->base($tiendaId), $destino ?? $this->principal($tiendaId))
            ?? throw ValidationException::withMessages(['moneda' => 'No hay una tasa disponible para convertir los precios del catálogo a esa moneda.']);
    }

    public function aplicar(iterable $articulos, float $factor): void
    {
        if ($factor === 1.0) {
            return;
        }

        foreach ($articulos as $articulo) {
            foreach (self::CAMPOS as $campo) {
                if (isset($articulo->{$campo})) {
                    $articulo->{$campo} = round((float) $articulo->{$campo} * $factor, 2);
                }
            }
        }
    }
}
