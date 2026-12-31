<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReporteRentabilidad
{
    private const FUENTES = [
        ['tabla' => 'punto_venta', 'id' => 'id_venta', 'detalle' => 'punto_venta_detalles', 'relacion' => 'id_venta', 'fecha' => 'fecha_creacion'],
        ['tabla' => 'facturas', 'id' => 'id_factura', 'detalle' => 'facturas_detalles', 'relacion' => 'id_factura', 'fecha' => 'fecha_creacion'],
        ['tabla' => 'pedidos_web', 'id' => 'id', 'detalle' => 'pedidos_web_detalles', 'relacion' => 'pedido_web_id', 'fecha' => 'confirmado_en'],
    ];

    public function generar(int $tiendaId, DateTimeInterface $desde, DateTimeInterface $hasta, ?string $buscar = null, ?string $tipo = null, bool $soloFacturas = false): array
    {
        $productos = [];
        $ventas = [];
        $mensual = [];
        $limiteInicial = CarbonImmutable::instance($desde)->setTimezone(config('app.timezone'));
        $limiteFinal = CarbonImmutable::instance($hasta)->setTimezone(config('app.timezone'));

        foreach ($soloFacturas ? [self::FUENTES[1]] : self::FUENTES as $fuente) {
            $consulta = $this->documentos($fuente, $tiendaId, $soloFacturas)
                ->where($fuente['fecha'], '>=', $limiteInicial)
                ->where($fuente['fecha'], '<', $limiteFinal);
            $consulta->chunkById(200, function ($documentos) use ($fuente, $tiendaId, $buscar, $tipo, $soloFacturas, &$productos, &$ventas, &$mensual) {
                $detalles = DB::table($fuente['detalle'].' as d')
                    ->leftJoin('articulos as a', function ($join) use ($tiendaId) {
                        $join->on('a.id_articulo', '=', 'd.id_articulo')->where('a.id_tienda', $tiendaId);
                    })
                    ->whereIn('d.'.$fuente['relacion'], $documentos->pluck($fuente['id']))
                    ->select('d.*', 'a.nombre_articulo', 'a.tipo_articulo as tipo_catalogo')
                    ->orderBy('d.'.$fuente['relacion'])->orderBy('d.id_articulo');
                if ($soloFacturas) {
                    $costos = DB::table('punto_venta_detalles as vd')->join('punto_venta as v', 'v.id_venta', '=', 'vd.id_venta')
                        ->where('v.id_tienda', $tiendaId)
                        ->whereIn('vd.id_venta', DB::table('facturas_detalles')->whereIn('id_factura', $documentos->pluck('id_factura'))->select('id_pedido'))
                        ->groupBy('vd.id_venta', 'vd.id_articulo')
                        ->select('vd.id_venta', 'vd.id_articulo')
                        ->selectRaw('CASE WHEN COUNT(vd.costo_unitario) = COUNT(*) AND SUM(vd.cantidad) > 0 THEN SUM(vd.costo_unitario * vd.cantidad) / SUM(vd.cantidad) ELSE NULL END as costo_venta');
                    $detalles->leftJoinSub($costos, 'cv', fn ($join) => $join->on('cv.id_venta', '=', 'd.id_pedido')->on('cv.id_articulo', '=', 'd.id_articulo'))
                        ->addSelect(DB::raw('COALESCE(d.costo_unitario, cv.costo_venta) as costo_facturado'));
                }
                $detalles = $detalles->get()->groupBy($fuente['relacion']);

                foreach ($documentos as $documento) {
                    $this->acumular($fuente, $documento, $detalles->get($documento->{$fuente['id']}, collect()), $buscar, $tipo, $productos, $ventas, $mensual);
                }
            }, $fuente['id']);
        }

        $filas = collect($productos)->map(fn ($fila) => $this->resultado($fila))->sortByDesc('ingresos')->values();
        $resumen = $filas->groupBy('moneda')->map(function (Collection $filas, string $moneda) use ($ventas) {
            return $this->resultado([
                'moneda' => $moneda,
                'cantidad' => $filas->sum('cantidad'),
                'ingresos_centavos' => $filas->sum('ingresos_centavos'),
                'costo_centavos' => $filas->sum('costo_centavos'),
                'lineas_sin_costo' => $filas->sum('lineas_sin_costo'),
                'documentos' => count($ventas[$moneda] ?? []),
                'facturacion_centavos' => $filas->sum('facturacion_centavos'),
                'unidades_productos' => $filas->whereIn('tipo', ['PRODUCTO', 'COMPUESTO'])->sum('cantidad'),
                'unidades_servicios' => $filas->where('tipo', 'SERVICIO')->sum('cantidad'),
                'ingresos_productos' => $filas->whereIn('tipo', ['PRODUCTO', 'COMPUESTO'])->sum('ingresos'),
                'ingresos_servicios' => $filas->where('tipo', 'SERVICIO')->sum('ingresos'),
            ]);
        })->values();

        $gastos = DB::table('gastos_operativos')->where('id_tienda', $tiendaId)->where('estado', '!=', 'ANULADO')
            ->where('fecha', '>=', CarbonImmutable::instance($desde)->setTimezone('America/Caracas')->toDateString())
            ->where('fecha', '<', CarbonImmutable::instance($hasta)->setTimezone('America/Caracas')->toDateString())
            ->selectRaw("moneda, SUM(CASE WHEN tipo = 'FIJO' THEN monto ELSE 0 END) as fijos, SUM(CASE WHEN tipo = 'VARIABLE' THEN monto ELSE 0 END) as variables")
            ->groupBy('moneda')->get()->keyBy('moneda');
        $resumen = $resumen->map(function ($fila) use ($gastos, $buscar, $tipo) {
            $g = $gastos->get($fila['moneda']);
            $fila['gastos_fijos'] = round((float) ($g->fijos ?? 0), 2);
            $fila['gastos_variables'] = round((float) ($g->variables ?? 0), 2);
            $fila['resultado_operativo'] = !$buscar && !$tipo && $fila['ganancia'] !== null ? round($fila['ganancia'] - $fila['gastos_fijos'] - $fila['gastos_variables'], 2) : null;
            return $fila;
        });
        return ['productos' => $filas, 'resumen' => $resumen, 'gastos' => $gastos,
            'mensual' => collect($mensual)->map(fn ($fila) => $this->resultado($fila))->values()];
    }

    private function documentos(array $fuente, int $tiendaId, bool $soloFacturas): Builder
    {
        $consulta = DB::table($fuente['tabla'])->where('id_tienda', $tiendaId);
        return match ($fuente['tabla']) {
            'punto_venta' => $consulta->whereNotIn('estatus', ['ANULADO', 'CANCELADO', 'EN ESPERA', 'PENDIENTE']),
            'facturas' => $consulta->where('tipo', 'VENT')->when(!$soloFacturas, fn ($query) => $query->where(function ($query) {
                $query->whereIn('origen', ['0', '00', ''])->orWhereNull('origen');
            })),
            'pedidos_web' => $consulta->whereIn('estado', ['CONFIRMADO', 'PREPARANDO', 'LISTO', 'DESPACHADO']),
        };
    }

    private function acumular(array $fuente, object $documento, Collection $detalles, ?string $buscar, ?string $tipo, array &$productos, array &$ventas, array &$mensual): void
    {
        $esWeb = $fuente['tabla'] === 'pedidos_web';
        $moneda = $documento->moneda_operacion ?: 'Sin moneda registrada';
        $bruto = (int) $detalles->sum(fn ($detalle) => (int) round((float) ($esWeb ? $detalle->subtotal : $detalle->total) * 100));
        $descuento = min($bruto, max(0, (int) round((float) ($documento->descuento ?? 0) * 100)));
        $acumulado = 0;
        $distribuido = 0;
        $facturadoDistribuido = 0;
        $mes = CarbonImmutable::parse($documento->{$fuente['fecha']}, config('app.timezone'))->setTimezone('America/Caracas')->format('Y-m');

        // Un documento antiguo sin detalle conserva su importe y queda pendiente de costo.
        if ($detalles->isEmpty()) {
            $importe = max(0, (float) $documento->total - (float) ($documento->igtf_monto ?? 0) - (float) ($documento->impuesto ?? 0)
                - (float) ($esWeb ? ($documento->costo_delivery ?? 0) : ($documento->envio ?? 0)));
            $detalles = collect([(object) [
                'id_articulo' => 0, 'nombre_articulo' => 'Venta sin detalle de productos', 'cantidad' => 0,
                'total' => $importe, 'subtotal' => $importe, 'costo_unitario' => null,
            ]]);
        }

        foreach ($detalles as $detalle) {
            $nombre = $esWeb ? ($detalle->nombre ?? $detalle->nombre_articulo) : $detalle->nombre_articulo;
            $nombre = $nombre ?: 'Producto #'.$detalle->id_articulo;
            $importe = (int) round((float) ($esWeb ? $detalle->subtotal : $detalle->total) * 100);
            $acumulado += $importe;
            $descuentoAcumulado = $bruto > 0 ? (int) round($descuento * $acumulado / $bruto) : 0;
            $neto = $importe - ($descuentoAcumulado - $distribuido);
            $distribuido = $descuentoAcumulado;
            $totalAcumulado = $bruto > 0 ? (int) round((float) $documento->total * 100 * $acumulado / $bruto) : (int) round((float) $documento->total * 100);
            $facturado = $totalAcumulado - $facturadoDistribuido;
            $facturadoDistribuido = $totalAcumulado;
            $tipoArticulo = $detalle->tipo_articulo ?? $detalle->tipo_catalogo ?? 'PRODUCTO';
            if ($tipo && $tipo !== $tipoArticulo) {
                continue;
            }
            if (filled($buscar) && mb_stripos($nombre, $buscar) === false && (string) $detalle->id_articulo !== $buscar) {
                continue;
            }

            $clave = $moneda.'|'.$detalle->id_articulo.'|'.$tipoArticulo;
            $productos[$clave] ??= [
                'id_articulo' => $detalle->id_articulo, 'nombre' => $nombre, 'moneda' => $moneda,
                'cantidad' => 0, 'ingresos_centavos' => 0, 'costo_centavos' => 0, 'lineas_sin_costo' => 0,
                'tipo' => $tipoArticulo, 'facturacion_centavos' => 0,
            ];
            $fila = &$productos[$clave];
            $fila['cantidad'] += (float) $detalle->cantidad;
            $fila['ingresos_centavos'] += $neto;
            $fila['facturacion_centavos'] += $facturado;
            $costo = property_exists($detalle, 'costo_facturado') ? $detalle->costo_facturado : $detalle->costo_unitario;
            $costoLinea = (int) round((float) $costo * (float) $detalle->cantidad * 100);
            if ($costo === null) {
                $fila['lineas_sin_costo']++;
            } else {
                $fila['costo_centavos'] += $costoLinea;
            }
            unset($fila);
            $claveMes = $mes.'|'.$moneda;
            $mensual[$claveMes] ??= ['mes' => $mes, 'moneda' => $moneda, 'ingresos_centavos' => 0, 'costo_centavos' => 0, 'lineas_sin_costo' => 0, 'facturacion_centavos' => 0];
            $mensual[$claveMes]['ingresos_centavos'] += $neto;
            $mensual[$claveMes]['costo_centavos'] += $costoLinea;
            $mensual[$claveMes]['lineas_sin_costo'] += $costo === null ? 1 : 0;
            $mensual[$claveMes]['facturacion_centavos'] += $facturado;
            $ventas[$moneda][$fuente['tabla'].'|'.$documento->{$fuente['id']}] = true;
        }
    }

    private function resultado(array $fila): array
    {
        $fila['ingresos'] = $fila['ingresos_centavos'] / 100;
        $fila['facturado'] = ($fila['facturacion_centavos'] ?? 0) / 100;
        $fila['costo'] = $fila['lineas_sin_costo'] > 0 ? null : $fila['costo_centavos'] / 100;
        $fila['ganancia'] = $fila['costo'] === null ? null : ($fila['ingresos_centavos'] - $fila['costo_centavos']) / 100;
        $fila['margen'] = $fila['ganancia'] !== null && $fila['ingresos'] > 0 ? $fila['ganancia'] / $fila['ingresos'] * 100 : null;
        if (isset($fila['documentos'])) {
            $fila['promedio_articulos'] = $fila['documentos'] > 0 ? $fila['unidades_productos'] / $fila['documentos'] : 0;
        }

        return $fila;
    }

    public function movimiento(int $tiendaId, Collection $filas, DateTimeInterface $hasta): array
    {
        $vendidos = $filas->whereIn('tipo', ['PRODUCTO','COMPUESTO'])->where('id_articulo', '>', 0)
            ->groupBy('id_articulo')->map(fn ($grupo) => [
                'id_articulo' => $grupo->first()['id_articulo'], 'nombre' => $grupo->first()['nombre'],
                'cantidad' => $grupo->sum('cantidad'),
            ])->filter(fn ($fila) => $fila['cantidad'] > 0);
        $sinVentas = DB::table('articulos')->where('id_tienda', $tiendaId)->whereIn('tipo_articulo', ['PRODUCTO','COMPUESTO'])
            ->where('estatus', 'ACTIVO')->where('activo', 'SI')
            ->where('fecha_creacion', '<', CarbonImmutable::instance($hasta)->setTimezone(config('app.timezone')))
            ->whereNotIn('id_articulo', $vendidos->keys())->orderBy('nombre_articulo')
            ->get(['id_articulo', 'nombre_articulo as nombre']);

        return ['mas' => $vendidos->sortByDesc('cantidad')->take(5)->values(),
            'menos' => $vendidos->sortBy('cantidad')->take(5)->values(), 'sin' => $sinVentas];
    }

    public function facturacionMensual(int $tiendaId, DateTimeInterface $desde, DateTimeInterface $hasta): Collection
    {
        $datos = $this->generar($tiendaId, $desde, $hasta, soloFacturas: true)['mensual'];
        $inicio = CarbonImmutable::instance($desde)->setTimezone('America/Caracas')->startOfMonth();
        $final = CarbonImmutable::instance($hasta)->setTimezone('America/Caracas');
        return $datos->pluck('moneda')->unique()->sort()->map(function ($moneda) use ($datos, $inicio, $final) {
            $meses = collect();
            for ($mes = $inicio; $mes->lt($final); $mes = $mes->addMonth()) {
                $fila = $datos->where('moneda', $moneda)->firstWhere('mes', $mes->format('Y-m'));
                $meses->push($fila ?? ['mes' => $mes->format('Y-m'), 'moneda' => $moneda,
                    'facturado' => 0, 'ingresos' => 0, 'costo' => 0, 'ganancia' => 0, 'lineas_sin_costo' => 0]);
            }
            return ['moneda' => $moneda, 'meses' => $meses];
        })->values();
    }
}
