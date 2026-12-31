@extends('layouts.master')

@section('titulo', 'Ganancias de ventas')
@section('body-class', 'rocco-insights-page')

@section('contenido')
<div class="dashboard-main-body">
    <x-operacion-encabezado area="Reportes" titulo="Ganancias de ventas"
        descripcion="Facturación, utilidad bruta y movimiento de productos y servicios.">
        <a href="{{ route('reportes.rentabilidad.exportar', [...request()->except('page'), 'formato' => 'csv']) }}" class="btn btn-outline-primary">
            <i class="ri-download-line me-1" aria-hidden="true"></i>Excel / CSV
        </a>
        <a href="{{ route('reportes.rentabilidad.exportar', [...request()->except('page'), 'formato' => 'pdf']) }}" class="btn btn-primary">
            <i class="ri-file-pdf-line me-1" aria-hidden="true"></i>Descargar PDF
        </a>
    </x-operacion-encabezado>
    @include('mensajes.MsjValidacion')
    <form method="GET" class="rocco-profit-filters" action="{{ route('reportes.rentabilidad.index') }}">
        <div><label for="profit-desde" class="form-label">Desde</label><input class="form-control" type="date" id="profit-desde" name="desde" value="{{ $desde->format('Y-m-d') }}" required></div>
        <div><label for="profit-hasta" class="form-label">Hasta</label><input class="form-control" type="date" id="profit-hasta" name="hasta" value="{{ $hasta->format('Y-m-d') }}" required></div>
        <div><label for="profit-tipo" class="form-label">Tipo</label><select class="form-select" id="profit-tipo" name="tipo"><option value="">Productos y servicios</option><option value="PRODUCTO" @selected($tipo === 'PRODUCTO')>Productos</option><option value="COMPUESTO" @selected($tipo === 'COMPUESTO')>Kits / compuestos</option><option value="SERVICIO" @selected($tipo === 'SERVICIO')>Servicios</option></select></div>
        <div class="rocco-profit-filters__search"><label for="profit-buscar" class="form-label">Artículo o servicio</label><input class="form-control" id="profit-buscar" name="buscar" value="{{ $buscar }}" placeholder="Busca por nombre o código" maxlength="120"></div>
        <button type="submit" class="btn btn-outline-primary">Consultar</button>
    </form>

    @include('Reportes.rentabilidad.resumen')
    <p class="rocco-profit-help">Ventas netas después de descuentos, sin IVA ni cargos de envío. El resultado bruto se calcula antes de gastos operativos. Cada moneda se presenta por separado.</p>

    @include('Reportes.rentabilidad.facturacion')
    @include('Reportes.rentabilidad.movimiento')

    <section class="rocco-profit-products" aria-labelledby="rentabilidad-productos">
        <header><h2 id="rentabilidad-productos">Resultado por producto o servicio</h2><p>{{ $tienda->nombre }} · {{ $desde->format('d/m/Y') }} — {{ $hasta->format('d/m/Y') }}</p></header>
        <div class="table-responsive">
            <table class="table mb-0 rocco-profit-table">
                <thead><tr><th scope="col">Producto</th><th scope="col">Moneda</th><th scope="col">Unidades</th><th scope="col">Ventas netas</th><th scope="col">Costo</th><th scope="col">Resultado bruto</th><th scope="col">Margen</th></tr></thead>
                <tbody>
                    @forelse ($productos as $fila)
                        <tr>
                            <td>{{ $fila['nombre'] }}<small class="d-block text-secondary-light">{{ $fila['tipo'] === 'SERVICIO' ? 'Servicio' : 'Producto' }}</small></td>
                            <td>{{ $fila['moneda'] }}</td>
                            <td>{{ rtrim(rtrim(number_format($fila['cantidad'], 4, ',', '.'), '0'), ',') }}</td>
                            <td>{{ number_format($fila['ingresos'], 2, ',', '.') }}</td>
                            <td>{{ $fila['costo'] === null ? 'Pendiente' : number_format($fila['costo'], 2, ',', '.') }}</td>
                            <td class="{{ $fila['ganancia'] !== null && $fila['ganancia'] < 0 ? 'rocco-profit-negative' : '' }}">{{ $fila['ganancia'] === null ? 'Pendiente' : number_format($fila['ganancia'], 2, ',', '.') }}</td>
                            <td>{{ $fila['margen'] === null ? '—' : number_format($fila['margen'], 1, ',', '.').' %' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-5 text-secondary-light">No hay ventas para los filtros seleccionados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($productos->hasPages())<div class="p-3">{{ $productos->links() }}</div>@endif
    </section>
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/inicio-informes.js') }}?v={{ filemtime(public_path('assets/js/inicio-informes.js')) }}"></script>
@endsection
