<?php

namespace App\Services\Fiscal;

use App\Contracts\ConectorFiscal;
use App\Models\IntegracionFiscal;
use App\Services\Fiscal\Conectores\ConectorGenericoJson;
use InvalidArgumentException;

class AdministradorConectoresFiscales
{
    public function resolver(IntegracionFiscal $integracion): ConectorFiscal
    {
        return match ($integracion->proveedor?->driver) {
            'generico_json' => app(ConectorGenericoJson::class),
            default => throw new InvalidArgumentException('El proveedor fiscal no tiene un conector instalado.'),
        };
    }
}
