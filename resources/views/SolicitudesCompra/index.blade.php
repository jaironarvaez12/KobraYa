@extends('layouts.master')
@section('titulo', 'Solicitudes de compra')
@section('contenido')
<div class="dashboard-main-body">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div><span class="text-sm text-secondary-light">Compras</span><h5 class="mb-0">Solicitudes y análisis de mercado</h5></div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('ordenes-compra.index') }}" class="btn btn-outline-secondary">Ver compras</a>
        <a href="{{ route('compras.nueva') }}" class="btn btn-primary"><i class="ri-add-line me-1"></i>Nueva compra</a>
    </div>
  </div>
  @include('mensajes.MsjExitoso')
  <div class="card"><div class="card-body p-24"><div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Código</th><th>Motivo</th><th>Destino</th><th>Requerida</th><th>Estado</th><th></th></tr></thead>
      <tbody>
      @forelse($solicitudes as $solicitud)
        <tr>
          <td class="fw-semibold">{{ $solicitud->codigo }}</td>
          <td>{{ $solicitud->motivo }}</td>
          <td>{{ $solicitud->almacen?->nombre_almacen }}</td>
          <td>{{ $solicitud->fecha_requerida?->format('d/m/Y') ?? 'Sin fecha' }}</td>
          <td><span class="rocco-movement-badge {{ $solicitud->estado === 'ORDENADA' ? 'is-entry' : '' }}">{{ str_replace('_', ' ', $solicitud->estado) }}</span></td>
          <td class="text-end"><a href="{{ route('solicitudes-compra.show', $solicitud) }}" class="btn btn-outline-primary btn-sm">Abrir análisis</a></td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-center text-secondary-light py-32">No hay solicitudes de compra.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div></div></div>
</div>
@endsection
