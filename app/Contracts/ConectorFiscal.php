<?php

namespace App\Contracts;

use App\Models\IntegracionFiscal;

interface ConectorFiscal
{
    /** @return array{ok: bool, mensaje: string, datos?: array} */
    public function probar(IntegracionFiscal $integracion): array;

    /** @return array{ok: bool, estado: string, mensaje: string, datos: array} */
    public function emitir(IntegracionFiscal $integracion, array $documento, string $claveIdempotencia): array;
}
