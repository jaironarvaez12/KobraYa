<section class="rocco-insights-panel" aria-labelledby="vencimientos-inicio">
    <header><div><h2 id="vencimientos-inicio">Cobros y pagos por vencer</h2><p>Saldos pendientes de esta sucursal, al {{ $fechaLocal->format('d/m/Y') }}.</p></div></header>
    @php($monedasCartera = collect($vencimientos)->flatMap(fn ($grupo) => $grupo['tramos']->pluck('moneda'))->unique()->sort())
    @foreach ($monedasCartera as $monedaCartera)
        @php($datosGrafica = ['moneda' => $monedaCartera, 'cobrar' => $vencimientos['cobrar']['tramos']->firstWhere('moneda', $monedaCartera), 'pagar' => $vencimientos['pagar']['tramos']->firstWhere('moneda', $monedaCartera)])
        <div class="rocco-insights-currency"><strong>{{ $monedaCartera }}</strong><div data-grafica-vencimientos aria-label="Vencimientos de cobros y pagos en {{ $monedaCartera }}"><script type="application/json" data-chart-values>@json($datosGrafica)</script></div>
            <details class="rocco-insights-data"><summary>Ver saldos por vencimiento</summary><div class="table-responsive"><table class="table rocco-profit-table mb-0"><thead><tr><th>Vencimiento</th><th>Por cobrar</th><th>Por pagar</th></tr></thead><tbody>
                @foreach (['vencidas' => 'Ya vencidas', 'semana' => 'Hoy a 7 días', 'mes' => 'De 8 a 30 días', 'despues' => 'Más de 30 días'] as $campo => $etiqueta)
                    <tr><td>{{ $etiqueta }}</td><td>{{ number_format($datosGrafica['cobrar']->$campo ?? 0, 2, ',', '.') }}</td><td>{{ number_format($datosGrafica['pagar']->$campo ?? 0, 2, ',', '.') }}</td></tr>
                @endforeach
            </tbody></table></div></details>
        </div>
    @endforeach
    <div class="rocco-due-grid">
        @foreach (['cobrar' => 'Por cobrar', 'pagar' => 'Por pagar'] as $tipoCuenta => $tituloCuenta)
            <section><div class="rocco-due-heading"><h3>{{ $tituloCuenta }}</h3><a href="{{ route('reportes.cartera.index', ['tipo' => $tipoCuenta]) }}">Ver informe <i class="ri-arrow-right-line" aria-hidden="true"></i></a></div>
                <ul class="rocco-due-list">
                    @forelse ($vencimientos[$tipoCuenta]['proximas'] as $cuenta)
                        <li><span><strong>{{ $cuenta->nombre }}</strong><small>{{ $cuenta->numero_documento }} · Vence {{ \Carbon\CarbonImmutable::parse($cuenta->fecha_vencimiento)->format('d/m/Y') }}</small></span><b>{{ $cuenta->moneda }} {{ number_format($cuenta->saldo, 2, ',', '.') }}</b></li>
                    @empty<li class="rocco-insights-empty">No hay cuentas próximas a vencer.</li>@endforelse
                </ul>
            </section>
        @endforeach
    </div>
</section>
