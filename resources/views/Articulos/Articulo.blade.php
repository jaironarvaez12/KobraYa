@extends('layouts.master')

@section('titulo', 'Productos')

@section('contenido')
<div class="dashboard-main-body rocco-operation">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjError')
    @include('mensajes.MsjAlerta')
    @include('mensajes.MsjValidacion')

    <x-operacion-encabezado area="Inventario" titulo="Productos" descripcion="Consulta precios y existencias disponibles en esta tienda.">
        <a class="btn btn-outline-primary" href="{{ route('cargararticulos') }}">Importar Excel</a>
        <a class="btn btn-primary" href="{{ route('articulos.create') }}"><i class="ri-add-line" aria-hidden="true"></i> Agregar producto</a>
    </x-operacion-encabezado>

    @if ($factorPrincipal === null)
        <p class="alert alert-warning">La conversión a {{ $codigoPrincipal }} no está disponible. Se muestran los precios guardados en {{ $monedaCatalogo }}.</p>
    @endif
    <div class="card rocco-operation-list">
        <form method="GET" action="{{ route('articulos.index') }}" class="rocco-operation-filters">
            <div class="rocco-operation-filters__search">
                <label class="form-label" for="catalogo-buscar">Buscar producto</label>
                <input type="search" id="catalogo-buscar" name="buscar" class="form-control" maxlength="120" placeholder="Nombre, referencia o código de barras" value="{{ $filtros['buscar'] ?? '' }}">
            </div>
            <div>
                <label class="form-label" for="catalogo-categoria">Categoría</label>
                <select id="catalogo-categoria" name="categoria" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id_categoria }}" @selected(($filtros['categoria'] ?? null) == $categoria->id_categoria)>{{ $categoria->nombre_categoria }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="catalogo-disponibilidad">Disponibilidad</label>
                <select id="catalogo-disponibilidad" name="disponibilidad" class="form-select">
                    <option value="">Todos</option>
                    <option value="disponible" @selected(($filtros['disponibilidad'] ?? null) === 'disponible')>Con disponibilidad</option>
                    <option value="sin-disponible" @selected(($filtros['disponibilidad'] ?? null) === 'sin-disponible')>Sin disponibilidad</option>
                </select>
            </div>
            <div class="rocco-operation-filters__actions">
                <button class="btn btn-primary" type="submit">Filtrar</button>
                @if (array_filter($filtros))
                    <a class="btn btn-light" href="{{ route('articulos.index') }}">Limpiar</a>
                @endif
            </div>
        </form>

        @if ($articulos->isNotEmpty())
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Producto</th><th scope="col">Disponible</th><th scope="col">Unidad</th><th scope="col" class="text-end">Al detal</th><th scope="col" class="text-end">Al mayor</th><th scope="col" class="text-end">Acción</th></tr></thead>
                    <tbody>
                        @foreach ($articulos as $articulo)
                            <tr>
                                <td>
                                    <div class="rocco-product-cell">
                                        <span class="rocco-product-cell__image">
                                            @if ($articulo->imagen_articulo && is_file(public_path($articulo->imagen_articulo)))
                                                <img src="{{ asset($articulo->imagen_articulo) }}" alt="" width="44" height="44" loading="lazy">
                                            @else
                                                <iconify-icon icon="solar:box-outline" aria-hidden="true"></iconify-icon>
                                            @endif
                                        </span>
                                        <div>
                                            <a class="fw-semibold" href="{{ route('articulos.edit', $articulo->id_articulo) }}">{{ $articulo->nombre_articulo }}</a>
                                            <small>{{ $articulo->referencia ?: ($articulo->codigo_barra ?: '#'.$articulo->id_articulo) }} · {{ $articulo->tipo_articulo === 'SERVICIO' ? 'Servicio' : 'Producto' }}@if ($articulo->activo !== 'SI') · Inactivo @endif</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($articulo->tipo_articulo === 'SERVICIO')
                                        <span class="rocco-operation-tag rocco-operation-tag--muted">Sin inventario</span>
                                    @else
                                    <span class="rocco-operation-tag {{ $articulo->stock_disponible > 0 ? 'rocco-operation-tag--ok' : 'rocco-operation-tag--muted' }}">
                                        {{ $articulo->stock_disponible > 0 ? rtrim(rtrim(number_format($articulo->stock_disponible, 4, ',', '.'), '0'), ',') : 'Sin disponible' }}
                                    </span>
                                    @if ($articulo->stock_reservado > 0)
                                        <small class="d-block text-secondary-light mt-1">{{ rtrim(rtrim(number_format($articulo->stock_reservado, 4, ',', '.'), '0'), ',') }} reservado</small>
                                    @endif
                                    @endif
                                </td>
                                <td>{{ $articulo->nombre_unidad }}</td>
                                @foreach ([$articulo->precio, $articulo->tarifa_distribuidor ?: null] as $precioBase)
                                    <td class="text-end text-nowrap">
                                        @if ($precioBase !== null)
                                            <strong>{{ $factorPrincipal !== null ? $codigoPrincipal : $monedaCatalogo }} {{ number_format($precioBase * ($factorPrincipal ?? 1), 2, ',', '.') }}</strong>
                                            @if ($factorPrincipal !== null && $factorAlterno !== null)
                                                <small class="d-block text-secondary-light">{{ $monedaAlterna }} {{ number_format($precioBase * $factorAlterno, 2, ',', '.') }}</small>
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-end"><a class="rocco-operation-link" href="{{ route('articulos.edit', $articulo->id_articulo) }}" aria-label="Editar {{ $articulo->nombre_articulo }}">Editar</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="rocco-operation-list__footer">
                <span>{{ $articulos->firstItem() }}–{{ $articulos->lastItem() }} de {{ $articulos->total() }} productos</span>
                @if ($articulos->hasPages())
                    {{ $articulos->links('pagination::simple-bootstrap-5') }}
                @endif
            </div>
        @else
            <div class="rocco-operation-empty">
                <iconify-icon icon="solar:box-outline" aria-hidden="true"></iconify-icon>
                <strong>{{ array_filter($filtros) ? 'No encontramos productos con esos filtros' : 'Aún no hay productos' }}</strong>
                <p>{{ array_filter($filtros) ? 'Prueba otro nombre o limpia los filtros.' : 'Agrega el primero o importa tu catálogo desde Excel.' }}</p>
                <a class="btn btn-outline-primary" href="{{ array_filter($filtros) ? route('articulos.index') : route('articulos.create') }}">{{ array_filter($filtros) ? 'Limpiar filtros' : 'Agregar producto' }}</a>
            </div>
        @endif
    </div>
</div>
@endsection

    
  

  
