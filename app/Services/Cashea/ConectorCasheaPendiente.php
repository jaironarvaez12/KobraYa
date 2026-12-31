<?php

namespace App\Services\Cashea;

use App\Models\{IntegracionCashea, OperacionCashea};
use LogicException;

final class ConectorCasheaPendiente implements ConectorCashea
{
    private function pendiente(): never
    {
        throw new LogicException('La conexión real con Cashea está deshabilitada hasta implementar y validar su documentación oficial.');
    }

    public function crear(IntegracionCashea $integracion, OperacionCashea $operacion): array { $this->pendiente(); }
    public function consultar(IntegracionCashea $integracion, OperacionCashea $operacion): array { $this->pendiente(); }
    public function cancelar(IntegracionCashea $integracion, OperacionCashea $operacion): array { $this->pendiente(); }
    public function validarNotificacion(IntegracionCashea $integracion, string $cuerpo, array $cabeceras): array { $this->pendiente(); }
}
