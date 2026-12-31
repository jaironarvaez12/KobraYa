<?php

namespace App\Services\Cashea;

use App\Models\{IntegracionCashea, OperacionCashea};

/** Contrato interno del ERP. No representa el protocolo de la API de Cashea. */
interface ConectorCashea
{
    public function crear(IntegracionCashea $integracion, OperacionCashea $operacion): array;
    public function consultar(IntegracionCashea $integracion, OperacionCashea $operacion): array;
    public function cancelar(IntegracionCashea $integracion, OperacionCashea $operacion): array;
    public function validarNotificacion(IntegracionCashea $integracion, string $cuerpo, array $cabeceras): array;
}
