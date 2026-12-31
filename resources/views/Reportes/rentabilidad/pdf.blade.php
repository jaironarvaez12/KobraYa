<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Ganancias de ventas</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        h1 { font-size: 20px; margin: 0 0 7px; }
        h2 { font-size: 13px; margin: 18px 0 8px; }
        p { color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7px; border-bottom: 1px solid #e2e8f0; text-align: right; }
        th:first-child, td:first-child { text-align: left; }
        th { background: #f1f5f9; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .negative { color: #b91c1c; }
    </style>
</head>
<body>
    <h1>Ganancias de ventas</h1>
    <p>{{ $tienda->empresa->razon_social }} · {{ $tienda->nombre }}<br>{{ $desde->format('d/m/Y') }} — {{ $hasta->format('d/m/Y') }} @if($buscar) · {{ $buscar }} @endif</p>
    <h2>Resumen general</h2>
    <table>
        <thead><tr><th>Moneda</th><th>Ventas</th><th>Ventas netas</th><th>Costo</th><th>Resultado bruto</th><th>Margen</th></tr></thead>
        <tbody>
            @forelse ($resumen as $fila)
                <tr><td>{{ $fila['moneda'] }}</td><td>{{ $fila['documentos'] }}</td>
                    @foreach (['ingresos', 'costo', 'ganancia', 'margen'] as $campo)
                        <td>{{ $fila[$campo] === null ? 'Pendiente' : number_format($fila[$campo], 2, ',', '.').($campo === 'margen' ? ' %' : '') }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="6">No hay ventas para los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
    </table>
    <h2>Gastos y resultado operativo estimado</h2><p>Gastos de la sucursal registrados en el período, incluidos pendientes. No se prorratean por artículo.</p>
    <table><thead><tr><th>Moneda</th><th>Gastos fijos</th><th>Gastos variables</th><th>Resultado operativo estimado</th></tr></thead><tbody>
    @foreach($resumen as $fila)<tr><td>{{ $fila['moneda'] }}</td><td>{{ number_format($fila['gastos_fijos'] ?? 0,2,',','.') }}</td><td>{{ number_format($fila['gastos_variables'] ?? 0,2,',','.') }}</td><td>{{ ($fila['resultado_operativo'] ?? null) === null ? 'Consulta general' : number_format($fila['resultado_operativo'],2,',','.') }}</td></tr>@endforeach
    </tbody></table>
    <h2>Productos y servicios</h2>
    <table><thead><tr><th>Moneda</th><th>Unidades de productos</th><th>Ventas netas de productos</th><th>Unidades de servicios</th><th>Ventas netas de servicios</th><th>Artículos por venta</th></tr></thead><tbody>
        @foreach ($resumen as $fila)
            <tr><td>{{ $fila['moneda'] }}</td>@foreach (['unidades_productos', 'ingresos_productos', 'unidades_servicios', 'ingresos_servicios', 'promedio_articulos'] as $campo)<td>{{ number_format($fila[$campo], 2, ',', '.') }}</td>@endforeach</tr>
        @endforeach
    </tbody></table>
    <h2>Facturación mensual (facturas de venta emitidas)</h2>
    <table><thead><tr><th>Mes</th><th>Moneda</th><th>Total con IVA y envío</th><th>Facturación neta</th><th>Utilidad bruta</th></tr></thead><tbody>
        @foreach ($facturacion as $grupo) @foreach ($grupo['meses'] as $fila)
            <tr><td>{{ $fila['mes'] }}</td><td>{{ $grupo['moneda'] }}</td><td>{{ number_format($fila['facturado'], 2, ',', '.') }}</td><td>{{ number_format($fila['ingresos'], 2, ',', '.') }}</td><td>{{ $fila['ganancia'] === null ? 'Pendiente' : number_format($fila['ganancia'], 2, ',', '.') }}</td></tr>
        @endforeach @endforeach
    </tbody></table>
    <h2>Movimiento por unidades del período</h2>
    <table><thead><tr><th>Más vendidos</th><th>Unidades</th><th>Menos vendidos</th><th>Unidades</th></tr></thead><tbody>
        @for ($i = 0; $i < max($movimiento['mas']->count(), $movimiento['menos']->count()); $i++)
            <tr><td>{{ $movimiento['mas'][$i]['nombre'] ?? '—' }}</td><td>{{ $movimiento['mas'][$i]['cantidad'] ?? '—' }}</td><td>{{ $movimiento['menos'][$i]['nombre'] ?? '—' }}</td><td>{{ $movimiento['menos'][$i]['cantidad'] ?? '—' }}</td></tr>
        @endfor
    </tbody></table>
    <p>Sin ventas (catálogo activo): {{ $movimiento['sin']->pluck('nombre')->implode(', ') ?: 'Ninguno' }}.</p>
    <h2>Resultado por producto</h2>
    <table>
        <thead><tr><th>Producto</th><th>Moneda</th><th>Unidades</th><th>Ventas netas</th><th>Costo</th><th>Resultado bruto</th><th>Margen</th></tr></thead>
        <tbody>
            @foreach ($productos as $fila)
                <tr><td>{{ $fila['nombre'] }} ({{ $fila['tipo'] === 'SERVICIO' ? 'Servicio' : 'Producto' }})</td><td>{{ $fila['moneda'] }}</td><td>{{ number_format($fila['cantidad'], 2, ',', '.') }}</td>
                    @foreach (['ingresos', 'costo', 'ganancia', 'margen'] as $campo)
                        <td class="{{ $campo === 'ganancia' && $fila[$campo] < 0 ? 'negative' : '' }}">{{ $fila[$campo] === null ? 'Pendiente' : number_format($fila[$campo], 2, ',', '.').($campo === 'margen' ? ' %' : '') }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <p>Ventas netas después de descuentos, sin IVA ni cargos de envío. Resultado bruto antes de gastos operativos. Pendiente indica que falta costo histórico. Los importes de distintas monedas se presentan por separado.</p>
</body>
</html>
