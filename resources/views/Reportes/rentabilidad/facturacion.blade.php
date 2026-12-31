<section class="rocco-insights-panel" aria-labelledby="facturacion-mensual">
    <header><div><h2 id="facturacion-mensual">Facturación y utilidad mensual</h2><p>Todas las facturas de venta emitidas en el período, sin filtros de artículo o tipo. La gráfica compara importes netos, sin IVA ni envío.</p></div></header>
    @forelse ($facturacion as $grupo)
        <div class="rocco-insights-currency">
            @php($ultimoMes = $grupo['meses']->last())
            <div class="rocco-due-heading"><strong>{{ $grupo['moneda'] }}</strong><span class="rocco-month-total">{{ \Carbon\CarbonImmutable::parse($ultimoMes['mes'].'-01')->locale('es')->translatedFormat('F Y') }} · Total facturado <b>{{ $grupo['moneda'] }} {{ number_format($ultimoMes['facturado'], 2, ',', '.') }}</b></span></div>
            <div data-grafica-facturacion aria-label="Facturación neta y utilidad bruta en {{ $grupo['moneda'] }}">
                <script type="application/json" data-chart-values>@json($grupo)</script>
            </div>
            <details class="rocco-insights-data"><summary>Ver importes mensuales</summary>
                <div class="table-responsive"><table class="table rocco-profit-table mb-0"><thead><tr><th>Mes</th><th>Total facturado</th><th>Facturación neta</th><th>Utilidad bruta</th></tr></thead><tbody>
                    @foreach ($grupo['meses'] as $fila)
                        <tr><td>{{ \Carbon\CarbonImmutable::parse($fila['mes'].'-01')->locale('es')->translatedFormat('M Y') }}</td><td>{{ number_format($fila['facturado'], 2, ',', '.') }}</td><td>{{ number_format($fila['ingresos'], 2, ',', '.') }}</td><td>{{ $fila['ganancia'] === null ? 'Costo pendiente' : number_format($fila['ganancia'], 2, ',', '.') }}</td></tr>
                    @endforeach
                </tbody></table></div>
            </details>
            <p class="rocco-profit-help">Total facturado incluye IVA y envío. Utilidad bruta antes de gastos operativos; si falta el costo histórico, el resultado queda pendiente.</p>
        </div>
    @empty
        <p class="rocco-insights-empty">Todavía no hay facturas emitidas en este período.</p>
    @endforelse
</section>
