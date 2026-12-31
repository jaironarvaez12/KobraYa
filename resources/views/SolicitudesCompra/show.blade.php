@extends('layouts.master')
@section('titulo', $solicitudesCompra->codigo)
@section('contenido')
<div class="dashboard-main-body">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24"><div><span class="text-sm text-secondary-light">Solicitud de compra</span><h5 class="mb-0">{{ $solicitudesCompra->codigo }} · {{ $solicitudesCompra->motivo }}</h5></div><a href="{{ route('solicitudes-compra.index') }}" class="btn btn-outline-secondary">Volver</a></div>
  @include('mensajes.MsjExitoso') @include('mensajes.MsjValidacion')
  @if($ordenGenerada)
    <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2">
      <span>Orden emitida: <strong>{{ $ordenGenerada->codigo }}</strong></span>
      <a href="{{ route('ordenes-compra.show', $ordenGenerada) }}" class="btn btn-outline-primary btn-sm">Abrir orden y recepción</a>
    </div>
  @endif
  <div class="row gy-4">
    <div class="col-xl-7">
      <div class="card mb-24"><div class="card-header"><h6 class="mb-1">Productos solicitados</h6><small class="text-secondary-light">Destino: {{ $solicitudesCompra->almacen?->nombre_almacen }}</small></div><div class="card-body p-0"><div class="table-responsive"><table class="table"><thead><tr><th>Producto</th><th>Cantidad</th><th>Nota</th></tr></thead><tbody>@foreach($solicitudesCompra->detalles as $detalle)<tr><td>{{ $detalle->articulo?->nombre_articulo }}</td><td>{{ number_format((float)$detalle->cantidad, 4, ',', '.') }}</td><td>{{ $detalle->observaciones ?: '—' }}</td></tr>@endforeach</tbody></table></div></div></div>
      <div class="card"><div class="card-header"><h6 class="mb-1">Comparación de proveedores</h6><small class="text-secondary-light">Las ofertas completas se ordenan por menor total dentro de cada moneda.</small></div><div class="card-body p-0"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Proveedor</th><th>Entrega</th><th class="text-end">Total</th><th>Estado</th><th></th></tr></thead><tbody>
        @forelse($comparacion as $fila)<tr><td class="fw-semibold">{{ $fila->proveedor->nombre_proveedor }}</td><td>{{ $fila->ofertas->max('dias_entrega') ?? '—' }} días</td><td class="text-end fw-bold">{{ $fila->moneda ? $fila->moneda.' '.number_format($fila->total, 2, ',', '.') : '—' }}</td><td>{{ !$fila->moneda ? 'Monedas distintas' : ($fila->completa ? 'Completa' : 'Faltan precios') }}</td><td class="text-end">@if($fila->completa && $solicitudesCompra->estado === 'EN_ANALISIS' && !$ordenGenerada)<form method="POST" action="{{ route('solicitudes-compra.generar-orden', $solicitudesCompra) }}">@csrf<input type="hidden" name="id_proveedor" value="{{ $fila->proveedor->id_proveedor }}"><button class="btn btn-primary btn-sm">Generar orden</button></form>@endif</td></tr>
        @empty<tr><td colspan="5" class="text-center text-secondary-light py-24">Agregue una oferta para comenzar la comparación.</td></tr>@endforelse
      </tbody></table></div></div></div>
    </div>
    @if($solicitudesCompra->estado === 'EN_ANALISIS' && !$ordenGenerada)
    <div class="col-xl-5"><div class="card rocco-sticky-card"><div class="card-header"><h6 class="mb-1">Registrar oferta</h6><small class="text-secondary-light">Ingrese la cotización de un proveedor.</small></div><div class="card-body p-24"><form method="POST" action="{{ route('solicitudes-compra.ofertas.store', $solicitudesCompra) }}">@csrf
      <div class="row gy-3 mb-20"><div class="col-md-7"><label class="form-label">Proveedor</label><select name="id_proveedor" class="form-select" required><option value="">Seleccione</option>@foreach($proveedores as $proveedor)<option value="{{ $proveedor->id_proveedor }}">{{ $proveedor->nombre_proveedor }}</option>@endforeach</select></div><div class="col-md-5"><label class="form-label">Moneda</label><select name="moneda" class="form-select" required>@foreach($monedas as $moneda)<option value="{{ $moneda->abreviatura_moneda }}">{{ $moneda->abreviatura_moneda }} · {{ $moneda->nombre_moneda }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">Días de entrega</label><input type="number" name="dias_entrega" class="form-control" min="0"></div><div class="col-md-6"><label class="form-label">Referencia</label><input name="referencia" class="form-control" placeholder="Cotización #"></div></div>
      @foreach($solicitudesCompra->detalles as $detalle)<div class="border rounded-3 p-12 mb-12"><strong class="d-block mb-8">{{ $detalle->articulo?->nombre_articulo }}</strong><div class="row g-2"><div class="col-7"><label class="text-xs">Precio unitario</label><input type="number" name="precios[{{ $detalle->id }}]" class="form-control" min="0.0001" step="0.0001" required></div><div class="col-5"><label class="text-xs">IVA %</label><input type="number" name="impuestos[{{ $detalle->id }}]" class="form-control" value="{{ config('roccocode.iva_general') }}" min="0" max="100" step="0.01"></div></div></div>@endforeach
      <button class="btn btn-primary w-100">Guardar en comparación</button>
    </form></div></div></div>
    @endif
  </div>
</div>
@endsection
