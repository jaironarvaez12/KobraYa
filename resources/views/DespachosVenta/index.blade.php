@extends('layouts.master')
@section('titulo', 'Despachos de venta')
@section('contenido')
<div class="dashboard-main-body">
  <div class="mb-24"><span class="text-sm text-secondary-light">Ventas</span><h5 class="mb-0">Despachos de inventario</h5></div>
  <div class="card"><div class="card-header"><h6 class="mb-1">Despachos procesados</h6><small class="text-secondary-light">Cada venta cobrada genera una salida auditable de inventario.</small></div><div class="card-body p-0"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Código</th><th>Venta</th><th>Fecha</th><th>Productos</th><th>Estado</th></tr></thead><tbody>
    @forelse($despachos as $despacho)<tr><td class="fw-semibold">{{ $despacho->codigo }}</td><td>#{{ $despacho->id_venta }}</td><td>{{ $despacho->fecha_despacho->format('d/m/Y h:i A') }}</td><td>{{ $despacho->detalles->count() }} líneas</td><td><span class="rocco-movement-badge is-entry">{{ $despacho->estado }}</span></td></tr>@empty<tr><td colspan="5" class="text-center text-secondary-light py-32">Aún no hay despachos registrados.</td></tr>@endforelse
  </tbody></table></div></div></div>
</div>
@endsection
