<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ReporteCartera
{
    public const TRAMOS = [
        'vigente' => 'Por vencer / vence hoy',
        'dias_1_30' => 'Vencido de 1 a 30 días',
        'dias_31_60' => 'Vencido de 31 a 60 días',
        'dias_61_90' => 'Vencido de 61 a 90 días',
        'dias_91_mas' => 'Vencido más de 90 días',
    ];

    public function fecha(): CarbonImmutable
    {
        return CarbonImmutable::now('America/Caracas')->startOfDay();
    }

    public function configuracion(string $tipo): array
    {
        abort_unless(in_array($tipo, ['cobrar', 'pagar'], true), 404);

        return $tipo === 'cobrar'
            ? ['tabla' => 'cuentas_cobrar', 'terceros' => 'clientes', 'llave' => 'id_cliente', 'nombre' => 'nombre_cliente', 'etiqueta' => 'Cliente']
            : ['tabla' => 'cuentas_pagar', 'terceros' => 'proveedores', 'llave' => 'id_proveedor', 'nombre' => 'nombre_proveedor', 'etiqueta' => 'Proveedor'];
    }

    public function cuentas(string $tipo, int $empresaId, int $tiendaId, array $filtros = []): Builder
    {
        $config = $this->configuracion($tipo);
        $query = DB::table($config['tabla'].' as c')
            ->join($config['terceros'].' as t', function ($join) use ($config) {
                $join->on('t.'.$config['llave'], '=', 'c.'.$config['llave'])
                    ->on('t.id_tienda', '=', 'c.id_tienda');
            })
            ->where('c.id_empresa', $empresaId)->where('c.id_tienda', $tiendaId);

        if (! empty($filtros['moneda'])) {
            $query->where('c.moneda', $filtros['moneda']);
        }
        if (! empty($filtros['buscar'])) {
            $query->where('t.'.$config['nombre'], 'like', '%'.$filtros['buscar'].'%');
        }

        return $query;
    }

    public function antiguedad(string $tipo, int $empresaId, int $tiendaId, array $filtros = []): Builder
    {
        $config = $this->configuracion($tipo);
        $query = $this->cuentas($tipo, $empresaId, $tiendaId, $filtros)->where('c.saldo', '>', 0);
        $hoy = $this->fecha();

        if (($filtros['tramo'] ?? '') === 'vencida') {
            $query->where('c.fecha_vencimiento', '<', $hoy->toDateString());
        } elseif (isset(self::TRAMOS[$filtros['tramo'] ?? ''])) {
            [$condicion, $parametros] = $this->condicion($filtros['tramo']);
            $query->whereRaw($condicion, $parametros);
        }

        $query->select('t.'.$config['llave'].' as tercero_id', 't.'.$config['nombre'].' as nombre', 'c.moneda')
            ->selectRaw('COUNT(*) as documentos, SUM(c.saldo) as saldo, MIN(c.fecha_vencimiento) as primer_vencimiento')
            ->selectRaw('SUM(CASE WHEN c.fecha_vencimiento < ? THEN c.saldo ELSE 0 END) as vencido', [$hoy->toDateString()]);

        foreach (array_keys(self::TRAMOS) as $tramo) {
            [$condicion, $parametros] = $this->condicion($tramo);
            $query->selectRaw("SUM(CASE WHEN {$condicion} THEN c.saldo ELSE 0 END) as {$tramo}", $parametros);
        }

        return $query->groupBy('t.'.$config['llave'], 't.'.$config['nombre'], 'c.moneda');
    }

    public function resumen(Builder $agrupado)
    {
        $query = DB::query()->fromSub(clone $agrupado, 'saldos')->select('moneda')
            ->selectRaw('COUNT(*) as terceros, SUM(documentos) as documentos, SUM(saldo) as saldo, SUM(vencido) as vencido');
        foreach (array_keys(self::TRAMOS) as $tramo) {
            $query->selectRaw("SUM({$tramo}) as {$tramo}");
        }

        return $query->groupBy('moneda')->orderBy('moneda')->get();
    }

    private function condicion(string $tramo): array
    {
        $hoy = $this->fecha();

        return match ($tramo) {
            'vigente' => ['c.fecha_vencimiento >= ?', [$hoy->toDateString()]],
            'dias_1_30' => ['c.fecha_vencimiento >= ? AND c.fecha_vencimiento < ?', [$hoy->subDays(30)->toDateString(), $hoy->toDateString()]],
            'dias_31_60' => ['c.fecha_vencimiento >= ? AND c.fecha_vencimiento < ?', [$hoy->subDays(60)->toDateString(), $hoy->subDays(30)->toDateString()]],
            'dias_61_90' => ['c.fecha_vencimiento >= ? AND c.fecha_vencimiento < ?', [$hoy->subDays(90)->toDateString(), $hoy->subDays(60)->toDateString()]],
            'dias_91_mas' => ['c.fecha_vencimiento < ?', [$hoy->subDays(90)->toDateString()]],
        };
    }

    public function panel(int $empresaId, int $tiendaId): array
    {
        $hoy = $this->fecha();
        $panel = [];
        foreach (['cobrar', 'pagar'] as $tipo) {
            $config = $this->configuracion($tipo);
            $consulta = $this->cuentas($tipo, $empresaId, $tiendaId)->where('c.saldo', '>', 0)
                ->where('c.estado', '!=', 'ANULADA');
            $panel[$tipo] = [
                'proximas' => (clone $consulta)->where('c.fecha_vencimiento', '>=', $hoy->toDateString())
                    ->orderBy('c.fecha_vencimiento')->orderBy('c.id')->limit(5)
                    ->get(['c.numero_documento', 'c.fecha_vencimiento', 'c.moneda', 'c.saldo', 't.'.$config['nombre'].' as nombre']),
                'tramos' => (clone $consulta)->select('c.moneda')
                    ->selectRaw('SUM(CASE WHEN c.fecha_vencimiento < ? THEN c.saldo ELSE 0 END) as vencidas', [$hoy->toDateString()])
                    ->selectRaw('SUM(CASE WHEN c.fecha_vencimiento >= ? AND c.fecha_vencimiento < ? THEN c.saldo ELSE 0 END) as semana', [$hoy->toDateString(), $hoy->addDays(8)->toDateString()])
                    ->selectRaw('SUM(CASE WHEN c.fecha_vencimiento >= ? AND c.fecha_vencimiento < ? THEN c.saldo ELSE 0 END) as mes', [$hoy->addDays(8)->toDateString(), $hoy->addDays(31)->toDateString()])
                    ->selectRaw('SUM(CASE WHEN c.fecha_vencimiento >= ? THEN c.saldo ELSE 0 END) as despues', [$hoy->addDays(31)->toDateString()])
                    ->groupBy('c.moneda')->get(),
            ];
        }
        return $panel;
    }
}
