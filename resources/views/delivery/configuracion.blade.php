@extends('layouts.master')
@section('titulo', 'Delivery y envíos')
@section('contenido')
<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjValidacion')

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <span class="rocco-eyebrow">TIENDA EN LÍNEA</span>
            <h5 class="mb-1">Delivery y envíos</h5>
            <p class="text-secondary-light mb-0">Define cómo entregas los pedidos y cuánto cuesta cada zona.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('metodos_pagos.index') }}" class="btn btn-outline-primary"><i class="ri-bank-card-line me-1"></i>Métodos de pago</a>
            <a href="{{ route('tienda-web.edit') }}" class="btn btn-light"><i class="ri-store-2-line me-1"></i>Volver a tienda en línea</a>
        </div>
    </div>

    <section class="card mb-4">
        <form method="POST" action="{{ route('delivery.update') }}">
            @csrf @method('PUT')
            <div class="card-header">
                <h6 class="mb-1">Formas de entrega</h6>
                <small class="text-secondary-light">El cliente solo verá las opciones que actives aquí.</small>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <label class="rocco-web-toggle h-100">
                            <div><strong>Retiro en tienda</strong><span>El cliente coordina y recoge su pedido en el establecimiento.</span></div>
                            <div class="form-switch"><input class="form-check-input" type="checkbox" name="metodos_entrega[]" value="RETIRO" @checked(in_array('RETIRO', old('metodos_entrega', $configuracion->entregas())))></div>
                        </label>
                    </div>
                    <div class="col-lg-6">
                        <label class="rocco-web-toggle h-100">
                            <div><strong>Delivery / envío</strong><span>Solicita dirección, ubicación y suma la tarifa de la zona.</span></div>
                            <div class="form-switch"><input class="form-check-input" type="checkbox" name="metodos_entrega[]" value="DELIVERY" @checked(in_array('DELIVERY', old('metodos_entrega', $configuracion->entregas())))></div>
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button class="btn btn-primary px-24"><i class="ri-save-line me-1"></i>Guardar formas de entrega</button>
            </div>
        </form>
    </section>

    <section class="card" id="zonas-entrega">
        <div class="card-header d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div>
                <span class="rocco-eyebrow">TARIFAS</span>
                <h6 class="mb-1">Zonas de delivery</h6>
                <small class="text-secondary-light">La tarifa seleccionada se suma automáticamente al total del pedido.</small>
            </div>
            <input type="search" class="form-control" style="width:240px" placeholder="Buscar zona" data-zone-search aria-label="Buscar zona de entrega">
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('tienda-web.zonas.store') }}" class="row g-3 align-items-end rounded-4 border p-3 mb-4 bg-base">
                @csrf
                <div class="col-lg-6"><label class="form-label" for="zona_nombre">Nombre de la zona</label><input class="form-control" id="zona_nombre" name="nombre" maxlength="160" placeholder="Ej. Alta Vista Norte" required></div>
                <div class="col-sm-5 col-lg-2"><label class="form-label" for="zona_precio">Tarifa ({{ $configuracion->moneda }})</label><input class="form-control" type="number" id="zona_precio" name="precio" min="0" step="0.01" value="0.00" required></div>
                <div class="col-sm-3 col-lg-1"><label class="form-label" for="zona_orden">Orden</label><input class="form-control" type="number" id="zona_orden" name="orden" min="0" value="0"></div>
                <div class="col-sm-4 col-lg-1"><label class="form-label d-block">Activa</label><div class="form-switch py-2"><input type="hidden" name="activa" value="0"><input class="form-check-input" type="checkbox" name="activa" value="1" checked></div></div>
                <div class="col-lg-2"><button class="btn btn-primary w-100 text-white"><i class="ri-add-line me-1"></i>Agregar</button></div>
            </form>

            <div class="table-responsive" style="max-height:620px">
                <table class="table align-middle mb-0">
                    <thead class="sticky-top bg-base"><tr><th>Zona</th><th style="width:180px">Tarifa</th><th style="width:110px">Orden</th><th style="width:100px">Estado</th><th class="text-end" style="width:150px">Acciones</th></tr></thead>
                    <tbody>
                    @forelse($zonasEntrega as $zona)
                        @php($formId = 'zona-'.$zona->id)
                        <tr data-zone-row data-zone-name="{{ Str::lower($zona->nombre) }}">
                            <td><input form="{{ $formId }}" class="form-control" name="nombre" value="{{ $zona->nombre }}" maxlength="160" required></td>
                            <td><div class="input-group"><span class="input-group-text">{{ $configuracion->moneda }}</span><input form="{{ $formId }}" class="form-control" type="number" name="precio" min="0" step="0.01" value="{{ number_format((float)$zona->precio,2,'.','') }}" required></div></td>
                            <td><input form="{{ $formId }}" class="form-control" type="number" name="orden" min="0" value="{{ $zona->orden }}"></td>
                            <td><div class="form-switch"><input form="{{ $formId }}" type="hidden" name="activa" value="0"><input form="{{ $formId }}" class="form-check-input" type="checkbox" name="activa" value="1" @checked($zona->activa)></div></td>
                            <td class="text-end">
                                <form id="{{ $formId }}" method="POST" action="{{ route('tienda-web.zonas.update',$zona) }}" class="d-inline">@csrf @method('PUT')<button class="btn btn-sm btn-outline-primary" title="Guardar zona"><i class="ri-save-line"></i></button></form>
                                <form method="POST" action="{{ route('tienda-web.zonas.destroy',$zona) }}" class="d-inline" onsubmit="return confirm('¿Eliminar esta zona de entrega?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Eliminar zona"><i class="ri-delete-bin-line"></i></button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary-light py-5">No hay zonas configuradas. Puedes usar solo retiro en tienda o agregar la primera zona de delivery.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('[data-zone-search]');
    search?.addEventListener('input', () => {
        const term = search.value.trim().toLocaleLowerCase('es');
        document.querySelectorAll('[data-zone-row]').forEach(row => {
            row.hidden = term !== '' && !row.dataset.zoneName.includes(term);
        });
    });
});
</script>
@endsection
