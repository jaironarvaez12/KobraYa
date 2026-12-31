<?php

namespace App\Services;

use App\Models\ConfiguracionOperativa;
use App\Models\Metodos_PagosModel;
use App\Models\TiendasModel;
use Illuminate\Validation\ValidationException;

class ImpuestoIgtf
{
    /** Cada importe es lo aplicado a la deuda, antes del IGTF adicional. */
    public function pagos(int $tiendaId, iterable $pagos, float $importeVenta): array
    {
        $tienda = TiendasModel::findOrFail($tiendaId);
        $config = ConfiguracionOperativa::where('id_empresa', $tienda->id_empresa)->lockForUpdate()->first()
            ?? ConfiguracionOperativa::paraEmpresa((int) $tienda->id_empresa);
        $tasa = $config->igtf_activo ? (float) $config->igtf_porcentaje : 0;
        $metodos = Metodos_PagosModel::where('id_tienda', $tiendaId)->orderBy('id_metodo')->lockForUpdate()->get()->keyBy('id_metodo');
        $restante = round($importeVenta, 2); $base = 0; $impuesto = 0; $resultado = [];
        // Aplica primero los cobros sin cambio. El excedente solo puede devolverse en efectivo.
        $lista = collect($pagos);
        foreach ($lista as $p) {
            if (!is_object($p) || !isset($p->id_metodo, $p->cantidad) || !is_numeric($p->cantidad) || !is_finite((float) $p->cantidad) || (float) $p->cantidad < 0) throw ValidationException::withMessages(['datos_pagos' => 'Los montos de los pagos deben ser números positivos.']);
        }
        if ($lista->pluck('id_metodo')->duplicates()->isNotEmpty()) throw ValidationException::withMessages(['datos_pagos' => 'Cada método debe aparecer una sola vez.']);
        $ordenados = $lista->sortBy(fn ($p) => app(GestionBancos::class)->tipo($metodos->get((int) $p->id_metodo)) === 'EFECTIVO' ? 1 : 0);
        foreach ($ordenados as $pago) {
            $metodo = $metodos->get((int) $pago->id_metodo);
            if (!$metodo || $metodo->activo !== 'SI' || !is_finite((float) $pago->cantidad) || (float) $pago->cantidad < 0) {
                throw ValidationException::withMessages(['datos_pagos' => 'Selecciona métodos activos de esta sucursal y montos válidos.']);
            }
            $recibido = round((float) $pago->cantidad, 2);
            if ($recibido === 0.0) continue;
            $aplicado = min($restante, $recibido);
            if ($recibido > $aplicado && app(GestionBancos::class)->tipo($metodo) !== 'EFECTIVO') {
                throw ValidationException::withMessages(['datos_pagos' => 'Los pagos bancarios no pueden superar el saldo de la venta. Solo el efectivo puede generar cambio.']);
            }
            $restante = round(max(0, $restante - $aplicado), 2);
            $gravado = $tasa > 0 && $metodo->aplica_igtf ? $aplicado : 0;
            $igtf = round($gravado * $tasa / 100, 2);
            $base += $gravado; $impuesto += $igtf;
            $resultado[] = (object) ['id_metodo' => $metodo->id_metodo, 'cantidad' => round($recibido + $igtf, 2),
                'aplicado' => $recibido, 'igtf_base' => $gravado, 'igtf_porcentaje' => $gravado > 0 ? $tasa : 0, 'igtf_monto' => $igtf];
        }
        return ['pagos' => collect($resultado), 'base' => round($base, 2), 'porcentaje' => $tasa, 'monto' => round($impuesto, 2)];
    }
}
