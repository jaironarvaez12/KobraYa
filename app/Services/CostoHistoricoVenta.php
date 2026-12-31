<?php

namespace App\Services;

use App\Models\ArticulosModel;
use Illuminate\Database\Eloquent\Model;

class CostoHistoricoVenta
{
    public function calcular(Model $documento, int $articuloId): ?float
    {
        $articulo = ArticulosModel::where('id_tienda', $documento->id_tienda)->find($articuloId);
        if (!$articulo || $articulo->precio_compra === null || (float) $articulo->precio_compra < 0) {
            return null;
        }

        $base = app(PreciosCatalogo::class)->base((int) $documento->id_tienda);
        $moneda = $documento->moneda_operacion;
        $costo = $articulo->tipo_articulo === 'COMPUESTO' ? app(ProductosCompuestos::class)->costo($articuloId, (int) $documento->id_tienda) : (float) $articulo->precio_compra;
        if ($costo === null) return null;
        if ($moneda === $base) {
            return round($costo, 6);
        }

        $tasa = (float) $documento->bcv_bs_por_usd;
        if ($tasa <= 0 || !in_array($base, ['USD', 'VES'], true) || !in_array($moneda, ['USD', 'VES'], true)) {
            return null;
        }

        return round($base === 'USD' ? $costo * $tasa : $costo / $tasa, 6);
    }
}
