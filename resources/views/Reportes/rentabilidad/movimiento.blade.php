<section class="rocco-insights-panel" aria-labelledby="movimiento-productos">
    <header><div><h2 id="movimiento-productos">Movimiento de productos</h2><p>Unidades vendidas en el período seleccionado. Los servicios se presentan en el resumen de ventas.</p></div></header>
    <div class="rocco-insights-ranking">
        @foreach (['mas' => 'Más vendidos', 'menos' => 'Menos vendidos'] as $clave => $titulo)
            <section><h3>{{ $titulo }}</h3><ol>
                @forelse ($movimiento[$clave] as $fila)
                    <li><span>{{ $fila['nombre'] }}</span><strong>{{ number_format($fila['cantidad'], 2, ',', '.') }} <small>uds.</small></strong></li>
                @empty
                    <li class="rocco-insights-empty">No hay unidades vendidas en este período.</li>
                @endforelse
            </ol></section>
        @endforeach
        <section><h3>Sin ventas <span class="badge bg-light text-dark">{{ $movimiento['sin']->count() }}</span></h3>
            <ul>
                @forelse ($movimiento['sin']->take(5) as $fila)<li>{{ $fila->nombre }}</li>
                @empty<li class="rocco-insights-empty">No hay productos activos sin ventas.</li>@endforelse
            </ul>
            @if ($movimiento['sin']->count() > 5)
                <details><summary>Ver {{ $movimiento['sin']->count() - 5 }} más</summary><ul>@foreach ($movimiento['sin']->skip(5) as $fila)<li>{{ $fila->nombre }}</li>@endforeach</ul></details>
            @endif
        </section>
    </div>
    <p class="rocco-profit-help">Catálogo activo de esta sucursal. Esta comparación es por unidades, no por valor monetario ni por índice de rotación de existencias. Los filtros de tipo y búsqueda no alteran este resumen del período.</p>
</section>
