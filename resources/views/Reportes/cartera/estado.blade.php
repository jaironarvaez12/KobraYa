@extends('layouts.master')
@section('titulo', 'Estado de cuenta')
@section('contenido')
<div class="dashboard-main-body">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-24">
        <div><span class="rocco-eyebrow">{{ $tipo === 'cobrar' ? 'CUENTAS POR COBRAR' : 'CUENTAS POR PAGAR' }}</span><h5 class="mb-8">Estado de cuenta · {{ $nombre }}</h5><p class="text-secondary-light mb-0">{{ $tienda->nombre }} · Saldos actuales al {{ $fecha->format('d/m/Y') }}</p></div>
        <div class="d-flex flex-wrap gap-2"><a class="btn btn-light" href="{{ route('reportes.cartera.index', $tipo) }}">Volver al reporte</a><a class="btn btn-primary" href="{{ route('reportes.cartera.estado', ['tipo' => $tipo, 'tercero' => $tercero, 'moneda' => request('moneda'), 'pdf' => 1]) }}"><i class="ri-file-pdf-line me-1" aria-hidden="true"></i> Descargar PDF</a></div>
    </div>
    <div class="card mb-24"><div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-lg-7"><strong>{{ $config['etiqueta'] }}: {{ $nombre }}</strong><p class="mb-1 text-secondary-light">{{ $persona->dni ?: 'Sin documento registrado' }}</p><p class="mb-0 text-sm">{{ $persona->telefono }} {{ $persona->correo ? ' · '.$persona->correo : '' }}</p></div>
            <div class="col-lg-5"><form method="GET" class="d-flex align-items-end gap-2"><div class="flex-grow-1"><label class="form-label" for="monedaEstado">Moneda</label><select class="form-select" name="moneda" id="monedaEstado"><option value="">Todas</option>@foreach($monedas as $moneda)<option value="{{ $moneda }}" @selected(request('moneda') === $moneda)>{{ $moneda }}</option>@endforeach</select></div><button class="btn btn-outline-primary">Consultar</button></form></div>
        </div>
    </div></div>
    @include('Reportes.cartera.resumen')
    <div class="card"><div class="card-header"><h6 class="mb-1">Documentos y saldos</h6><p class="text-sm text-secondary-light mb-0">Incluye documentos pendientes y pagados. Aplicado es la diferencia entre el importe original y el saldo actual, incluidos pagos previos incorporados a cartera.</p></div><div class="card-body p-0"><div class="table-responsive">@include('Reportes.cartera.documentos')</div></div>@if($cuentas->hasPages())<div class="card-footer">{{ $cuentas->links() }}</div>@endif</div>
</div>
@endsection
