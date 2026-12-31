<?php
namespace Tests\Concerns;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Processors\SQLiteProcessor;
use Illuminate\Support\Facades\DB;

trait SimulaIdsManualesMysql
{
    private function conIdsManualesMysql(callable $prueba): void
    {
        $conexion = DB::connection(); $anterior = $conexion->getPostProcessor();
        $conexion->setPostProcessor(new class extends SQLiteProcessor {
            public function processInsertGetId(Builder $query, $sql, $values, $sequence = null)
            {
                $id = parent::processInsertGetId($query, $sql, $values, $sequence);
                return in_array($query->from, ['punto_venta_detalles_pagos', 'facturas_detalles_pagos'], true) ? 0 : $id;
            }
        });
        try { $prueba(); } finally { $conexion->setPostProcessor($anterior); }
    }
}
