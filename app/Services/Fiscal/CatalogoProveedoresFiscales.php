<?php

namespace App\Services\Fiscal;

use App\Models\ProveedorFiscal;

class CatalogoProveedoresFiscales
{
    public function sincronizar(): void
    {
        foreach (config('facturacion_fiscal.proveedores', []) as $codigo => $datos) {
            ProveedorFiscal::updateOrCreate(
                ['codigo' => $codigo],
                [
                    'nombre' => $datos['nombre'],
                    'driver' => $datos['driver'],
                    'descripcion' => $datos['descripcion'] ?? null,
                    'capacidades' => $datos['capacidades'] ?? [],
                    'activo' => true,
                ]
            );
        }
    }
}
