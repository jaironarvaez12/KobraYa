<?php

namespace App\Services;

use App\Models\ImpuestosModel;
use Illuminate\Validation\ValidationException;

class EntradaPreciosProducto
{
    /** Catalog prices remain tax-exclusive, as expected by existing sales flows. */
    public function normalizar(array $datos, int $tiendaId): array
    {
        $impuesto = ImpuestosModel::where('id_tienda', $tiendaId)->whereKey($datos['id_iva'])->lockForUpdate()->first();
        if (!$impuesto || !is_numeric($impuesto->porcentaje) || $impuesto->porcentaje < 0 || $impuesto->porcentaje > 100) {
            throw ValidationException::withMessages(['id_iva' => 'Selecciona un impuesto válido de esta sucursal.']);
        }
        $factor = ($datos['precio_iva'] ?? 'EXCLUIDO') === 'INCLUIDO' ? 1 + (float) $impuesto->porcentaje / 100 : 1;
        $detal = round((float) $datos['precio'] / $factor, 6);
        if ($detal <= 0) throw ValidationException::withMessages(['precio' => 'El precio sin IVA debe ser mayor que cero.']);
        return [
            'precio' => $detal,
            // The public catalogue already consumes tarifa_publico as its final unit price.
            // Older callers that do not opt into this form keep their existing behaviour.
            'precio_publico' => array_key_exists('precio_iva', $datos)
                ? round($detal * (1 + (float) $impuesto->porcentaje / 100), 6) : $detal,
            'precio_mayor' => isset($datos['precio_mayor']) && $datos['precio_mayor'] !== ''
                ? round((float) $datos['precio_mayor'] / $factor, 6) : null,
        ];
    }
}
