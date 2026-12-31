@extends('layouts.master')
@section('titulo', 'Nueva solicitud de compra')
@section('contenido')
<div class="dashboard-main-body">
  <div class="d-flex align-items-center justify-content-between mb-24">
    <div><span class="text-sm text-secondary-light">Compras</span><h5 class="mb-0">Nueva solicitud de compra</h5></div>
    <a href="{{ route('solicitudes-compra.index') }}" class="btn btn-outline-secondary">Ver solicitudes</a>
  </div>
  @include('mensajes.MsjValidacion')
  <form method="POST" action="{{ route('solicitudes-compra.store') }}">@csrf
    <div class="card mb-24"><div class="card-header"><h6 class="mb-0">Necesidad de compra</h6></div><div class="card-body p-24">
      <div class="row gy-3">
        <div class="col-md-4"><label class="form-label">Almacén de destino *</label><select name="id_almacen" class="form-select" required><option value="">Seleccione</option>@foreach($almacenes as $almacen)<option value="{{ $almacen->id_almacen }}">{{ $almacen->nombre_almacen }}</option>@endforeach</select></div>
        <div class="col-md-5"><label class="form-label">Motivo *</label><input name="motivo" class="form-control" value="{{ old('motivo') }}" placeholder="Ej. Reposición de productos con bajo stock" required></div>
        <div class="col-md-3"><label class="form-label">Fecha requerida</label><input type="date" name="fecha_requerida" class="form-control" value="{{ old('fecha_requerida') }}"></div>
        <div class="col-12"><label class="form-label">Observaciones</label><textarea name="observaciones" class="form-control" rows="2">{{ old('observaciones') }}</textarea></div>
      </div>
    </div></div>
    <div class="card"><div class="card-header d-flex align-items-center justify-content-between"><div><h6 class="mb-1">Productos requeridos</h6><small class="text-secondary-light">Aquí solo se indica qué comprar; los precios se comparan después.</small></div><button type="button" id="agregarLineaSolicitud" class="btn btn-outline-primary btn-sm">Agregar producto</button></div>
      <div class="card-body p-24"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Producto</th><th width="180">Cantidad</th><th>Nota</th><th width="60"></th></tr></thead><tbody id="lineasSolicitud"></tbody></table></div>
      <div class="text-end mt-20"><button class="btn btn-primary px-24">Crear solicitud</button></div></div>
    </div>
  </form>
</div>
<template id="plantillaLineaSolicitud"><tr><td><select class="form-select articulo" required><option value="">Seleccione</option>@foreach($articulos as $articulo)<option value="{{ $articulo->id_articulo }}">{{ $articulo->nombre_articulo }}</option>@endforeach</select></td><td><input type="number" class="form-control cantidad" min="0.0001" step="0.0001" value="1" required></td><td><input class="form-control observacion" placeholder="Opcional"></td><td><button type="button" class="btn btn-outline-danger btn-sm quitar"><i class="ri-delete-bin-line"></i></button></td></tr></template>
@endsection
@section('scripts')
<script>
(() => { let indice = 0; const cuerpo = document.getElementById('lineasSolicitud'); const agregar = () => { const fila = document.getElementById('plantillaLineaSolicitud').content.cloneNode(true); fila.querySelector('.articulo').name = `detalles[${indice}][id_articulo]`; fila.querySelector('.cantidad').name = `detalles[${indice}][cantidad]`; fila.querySelector('.observacion').name = `detalles[${indice}][observaciones]`; fila.querySelector('.quitar').onclick = e => e.currentTarget.closest('tr').remove(); cuerpo.appendChild(fila); indice++; }; document.getElementById('agregarLineaSolicitud').onclick = agregar; agregar(); })();
</script>
@endsection
