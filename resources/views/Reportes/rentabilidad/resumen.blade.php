@foreach ($resumen as $fila)
    <section class="rocco-profit-summary" aria-label="Resultado en {{ $fila['moneda'] }}">
        <div class="rocco-profit-summary__heading">
            <strong>{{ $fila['moneda'] }}</strong>
            <span>{{ $fila['documentos'] }} {{ $fila['documentos'] === 1 ? 'venta' : 'ventas' }}</span>
        </div>
        <dl class="rocco-profit-metrics">
            <div><dt>Ventas netas</dt><dd>{{ number_format($fila['ingresos'], 2, ',', '.') }}</dd></div>
            <div><dt>Costo de lo vendido</dt><dd>{{ $fila['costo'] === null ? 'Pendiente' : number_format($fila['costo'], 2, ',', '.') }}</dd></div>
            <div class="{{ $fila['ganancia'] !== null && $fila['ganancia'] < 0 ? 'rocco-profit-negative' : 'rocco-profit-positive' }}">
                <dt>{{ $fila['ganancia'] !== null && $fila['ganancia'] < 0 ? 'Pérdida bruta' : 'Ganancia bruta' }}</dt>
                <dd>{{ $fila['ganancia'] === null ? 'Pendiente' : number_format($fila['ganancia'], 2, ',', '.') }}</dd>
            </div>
            <div><dt>Margen bruto</dt><dd>{{ $fila['margen'] === null ? '—' : number_format($fila['margen'], 1, ',', '.').' %' }}</dd></div>
        </dl>
        @if(array_key_exists('gastos_fijos', $fila))
        <dl class="rocco-profit-metrics border-top pt-16">
            <div><dt>Gastos fijos</dt><dd>{{ number_format($fila['gastos_fijos'],2,',','.') }}</dd></div>
            <div><dt>Gastos variables</dt><dd>{{ number_format($fila['gastos_variables'],2,',','.') }}</dd></div>
            <div><dt>Resultado operativo estimado</dt><dd>{{ $fila['resultado_operativo'] === null ? 'Consulta general' : number_format($fila['resultado_operativo'],2,',','.') }}</dd></div>
        </dl>
        <p class="text-sm text-secondary-light mb-0">Gastos registrados de la sucursal en el período, incluidos los pendientes. No se prorratean por artículo. El IGTF se registra separado del ingreso.</p>
        @endif
        <dl class="rocco-profit-breakdown">
            <div><dt>Productos · {{ number_format($fila['unidades_productos'], 2, ',', '.') }} uds.</dt><dd>{{ number_format($fila['ingresos_productos'], 2, ',', '.') }} {{ $fila['moneda'] }}</dd></div>
            <div><dt>Servicios · {{ number_format($fila['unidades_servicios'], 2, ',', '.') }} uds.</dt><dd>{{ number_format($fila['ingresos_servicios'], 2, ',', '.') }} {{ $fila['moneda'] }}</dd></div>
            <div><dt>Artículos por venta</dt><dd>{{ number_format($fila['promedio_articulos'], 2, ',', '.') }}</dd><small>Unidades de producto ÷ ventas del período.</small></div>
        </dl>
        @if ($fila['lineas_sin_costo'] > 0)
            <p class="rocco-profit-warning"><i class="ri-information-line" aria-hidden="true"></i> Falta el costo histórico en {{ $fila['lineas_sin_costo'] }} {{ $fila['lineas_sin_costo'] === 1 ? 'partida' : 'partidas' }}. El resultado queda pendiente.</p>
        @endif
    </section>
@endforeach
