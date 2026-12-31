@extends('layouts.master')

@section('titulo', 'Nueva compra directa')

@section('contenido')
@include('mensajes.MsjValidacion')

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h1 class="h5 fw-semibold mb-1">Nueva compra directa</h1>
            <span class="text-secondary-light text-sm">
                {{ $recepcionAutomatica ? 'Al guardar, los productos ingresan al almacén seleccionado.' : 'El inventario se actualiza al confirmar la recepción de los productos.' }}
            </span>
        </div>
        <a href="{{ route('ordenes-compra.index') }}" class="btn btn-outline-secondary btn-sm">Volver a compras</a>
    </div>

    @if ($proveedores->isEmpty() || $almacenes->isEmpty() || $articulos->isEmpty())
        <div class="alert alert-warning">
            Para registrar la compra necesitas al menos un proveedor, un almacén y un artículo en la tienda actual.
        </div>
    @endif

    <form method="POST" action="{{ route('ordenes-compra.store') }}" id="formOrdenCompra">
        @csrf
        <input type="hidden" name="tipo_compra" value="DIRECTA">
        <div class="card mb-24">
            <div class="card-header"><h6 class="mb-0">Datos de la compra</h6></div>
            <div class="card-body">
                <div class="row gy-3">
                    <div class="col-md-4">
                        <label class="form-label">Proveedor *</label>
                        <select name="id_proveedor" class="form-select" required>
                            <option value="">Seleccione</option>
                            @foreach ($proveedores as $proveedor)
                                <option value="{{ $proveedor->id_proveedor }}" @selected(old('id_proveedor') == $proveedor->id_proveedor)>{{ $proveedor->nombre_proveedor }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Almacén de destino *</label>
                        <select name="id_almacen" class="form-select" required>
                            <option value="">Seleccione</option>
                            @foreach ($almacenes as $almacen)
                                <option value="{{ $almacen->id_almacen }}" @selected(old('id_almacen') == $almacen->id_almacen)>{{ $almacen->nombre_almacen }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Moneda *</label>
                        <select name="moneda" class="form-select" required>
                            @foreach ($monedas as $moneda)
                                <option value="{{ $moneda->abreviatura_moneda }}" @selected(old('moneda', config('roccocode.currency')) === $moneda->abreviatura_moneda)>{{ $moneda->abreviatura_moneda }} · {{ $moneda->nombre_moneda }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-24">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Artículos</h6>
                <button type="button" class="btn btn-outline-primary btn-sm" id="agregarLinea">Agregar artículo</button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table bordered-table align-middle">
                        <thead><tr><th>Artículo</th><th width="140">Cantidad</th><th width="170">Precio</th><th width="130">IVA %</th><th width="160">Total</th><th width="70"></th></tr></thead>
                        <tbody id="lineasOrden"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="row gy-3">
                    <div class="col-md-6">
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" class="form-control" rows="4">{{ old('observaciones') }}</textarea>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Descuento</label>
                        <input type="number" name="descuento" id="descuento" class="form-control" min="0" step="0.01" value="{{ old('descuento', 0) }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Envío</label>
                        <input type="number" name="envio" id="envio" class="form-control" min="0" step="0.01" value="{{ old('envio', 0) }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Total estimado</label>
                        <div class="form-control fw-bold bg-neutral-100" id="totalOrden">0,00</div>
                    </div>
                </div>
                <x-equivalente-operacion origen="#totalOrden" selector-moneda="select[name=moneda]" />
                <div class="d-flex justify-content-end mt-24">
                    <button type="submit" class="btn btn-primary" @disabled($proveedores->isEmpty() || $almacenes->isEmpty() || $articulos->isEmpty())>Guardar compra</button>
                </div>
            </div>
        </div>
    </form>
</div>

<template id="plantillaLinea">
    <tr>
        <td>
            <select class="form-select articulo" required>
                <option value="">Seleccione</option>
                @foreach ($articulos as $articulo)
                    <option value="{{ $articulo->id_articulo }}" data-precio="{{ $articulo->precio_compra }}">{{ $articulo->nombre_articulo }}</option>
                @endforeach
            </select>
        </td>
        <td><input type="number" class="form-control cantidad" min="0.0001" step="0.0001" value="1" required></td>
        <td><input type="number" class="form-control precio" min="0" step="0.0001" value="0" required></td>
        <td><input type="number" class="form-control impuesto" min="0" max="100" step="0.01" value="0"></td>
        <td class="fw-medium total-linea">0,00</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger quitar-linea" title="Quitar">×</button></td>
    </tr>
</template>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const cuerpo = document.getElementById('lineasOrden');
    const plantilla = document.getElementById('plantillaLinea');
    const moneda = document.querySelector('select[name="moneda"]');
    const factores = @json($factoresCatalogo);
    let monedaAnterior = moneda.value;
    let indice = 0;

    const recalcular = () => {
        let total = 0;
        cuerpo.querySelectorAll('tr').forEach(fila => {
            const cantidad = Number(fila.querySelector('.cantidad').value || 0);
            const precio = Number(fila.querySelector('.precio').value || 0);
            const impuesto = Number(fila.querySelector('.impuesto').value || 0);
            const linea = cantidad * precio * (1 + impuesto / 100);
            fila.querySelector('.total-linea').textContent = linea.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            total += linea;
        });
        total = total - Number(document.getElementById('descuento').value || 0) + Number(document.getElementById('envio').value || 0);
        document.getElementById('totalOrden').textContent = total.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    const agregarLinea = () => {
        const fila = plantilla.content.firstElementChild.cloneNode(true);
        fila.querySelector('.articulo').name = `detalles[${indice}][id_articulo]`;
        fila.querySelector('.cantidad').name = `detalles[${indice}][cantidad]`;
        fila.querySelector('.precio').name = `detalles[${indice}][precio_unitario]`;
        fila.querySelector('.impuesto').name = `detalles[${indice}][porcentaje_impuesto]`;
        indice++;

        fila.querySelector('.articulo').addEventListener('change', event => {
            const opcion = event.target.selectedOptions[0];
            const factor = factores[moneda.value];
            fila.querySelector('.precio').value = opcion?.dataset.precio && factor
                ? (Number(opcion.dataset.precio) * factor).toFixed(2)
                : '';
            recalcular();
        });
        fila.querySelectorAll('input').forEach(input => input.addEventListener('input', recalcular));
        fila.querySelector('.quitar-linea').addEventListener('click', () => {
            fila.remove();
            if (!cuerpo.children.length) agregarLinea();
            recalcular();
        });
        cuerpo.appendChild(fila);
        recalcular();
    };

    document.getElementById('agregarLinea').addEventListener('click', agregarLinea);
    moneda.addEventListener('change', () => {
        const anterior = factores[monedaAnterior];
        const nuevo = factores[moneda.value];
        for (const campo of cuerpo.querySelectorAll('.precio')) {
            campo.value = anterior && nuevo && campo.value !== ''
                ? (Number(campo.value) * nuevo / anterior).toFixed(4)
                : '';
        }
        for (const id of ['descuento', 'envio']) {
            const campo = document.getElementById(id);
            campo.value = anterior && nuevo ? (Number(campo.value || 0) * nuevo / anterior).toFixed(2) : '0';
        }
        monedaAnterior = moneda.value;
        recalcular();
    });
    document.getElementById('descuento').addEventListener('input', recalcular);
    document.getElementById('envio').addEventListener('input', recalcular);
    agregarLinea();
});
</script>
@endsection
