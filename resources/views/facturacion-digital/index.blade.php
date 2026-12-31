@extends('layouts.master')
@section('titulo', 'Facturación digital')
@section('contenido')
<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjValidacion')

    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-24">
        <div>
            <span class="rocco-eyebrow">CONFIGURACIÓN FISCAL</span>
            <h1 class="mb-1">Facturación digital</h1>
            <p class="text-secondary-light mb-0">Prepara y controla conexiones con imprentas digitales sin alterar las ventas actuales.</p>
        </div>
        <button class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#nuevaConexion">
            <i class="ri-link-m"></i> Nueva conexión
        </button>
    </div>

    <div class="alert rocco-info-banner mb-24">
        <i class="ri-shield-check-line"></i>
        <div><strong>La factura interna no se presenta como fiscal automáticamente.</strong><br><span>Solo cambia a emitida cuando un proveedor configurado confirma su recepción y devuelve la identificación fiscal.</span></div>
    </div>

    <div class="row g-3 mb-24">
        @php
            $conActivas = $integraciones->where('estado', 'ACTIVA')->count();
            $emitidas = $documentos->where('estado', 'EMITIDA')->count();
            $incidencias = $documentos->whereIn('estado', ['RECHAZADA', 'CONTINGENCIA'])->count();
        @endphp
        <div class="col-md-4"><div class="card h-100 p-20"><span class="text-secondary-light text-sm">Conexiones configuradas</span><div class="d-flex align-items-end justify-content-between mt-2"><strong class="fs-2">{{ $integraciones->count() }}</strong><span class="badge bg-success-focus text-success-600">{{ $conActivas }} verificadas</span></div></div></div>
        <div class="col-md-4"><div class="card h-100 p-20"><span class="text-secondary-light text-sm">Documentos confirmados</span><div class="d-flex align-items-end justify-content-between mt-2"><strong class="fs-2">{{ $emitidas }}</strong><i class="ri-file-check-line text-primary fs-3"></i></div></div></div>
        <div class="col-md-4"><div class="card h-100 p-20"><span class="text-secondary-light text-sm">Por revisar</span><div class="d-flex align-items-end justify-content-between mt-2"><strong class="fs-2">{{ $incidencias }}</strong><span class="text-secondary-light text-sm">Rechazos o contingencias</span></div></div></div>
    </div>

    <div class="card mb-24">
        <div class="card-header d-flex align-items-center justify-content-between gap-3"><div><h5 class="mb-1">Imprentas y proveedores</h5><p class="text-secondary-light mb-0 text-sm">Puedes conservar varias conexiones y elegir una predeterminada.</p></div></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead><tr><th>Conexión</th><th>Ambiente</th><th>Estado</th><th>Última prueba</th><th>Emisión</th><th class="text-end">Acción</th></tr></thead>
                    <tbody>
                    @forelse($integraciones as $integracion)
                        @php($estadoClase = ['ACTIVA' => 'bg-success-focus text-success-600', 'ERROR' => 'bg-danger-focus text-danger-600', 'INACTIVA' => 'bg-neutral-200 text-neutral-600'][$integracion->estado] ?? 'bg-warning-focus text-warning-700')
                        <tr>
                            <td><div class="fw-semibold">{{ $integracion->nombre }} @if($integracion->predeterminada)<span class="badge bg-primary-focus text-primary-600 ms-1">Predeterminada</span>@endif</div><span class="text-secondary-light text-sm">{{ $integracion->proveedor?->nombre }}</span></td>
                            <td><span class="rocco-code-pill">{{ $integracion->ambiente }}</span></td>
                            <td><span class="badge {{ $estadoClase }}">{{ str_replace('_', ' ', $integracion->estado) }}</span></td>
                            <td>{{ $integracion->ultima_prueba_at?->format('d/m/Y H:i') ?? 'Sin probar' }}</td>
                            <td>{{ $integracion->emision_habilitada ? 'Habilitada' : 'Bloqueada' }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('facturacion-digital.integraciones.edit', $integracion) }}">Configurar</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="rocco-empty-state py-5"><i class="ri-link-unlink-m"></i><span>Aún no hay proveedores conectados.</span><small>Crea la primera conexión en ambiente de pruebas.</small></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-1">Facturas internas pendientes</h5><p class="text-secondary-light mb-0 text-sm">Preparar crea un snapshot inmutable para revisión; todavía no lo envía.</p></div>
                <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0 align-middle"><thead><tr><th>Factura</th><th>Fecha</th><th>Total</th><th class="text-end">Acción</th></tr></thead><tbody>
                    @forelse($facturasPendientes as $factura)
                        <tr><td><strong>{{ $factura->codigo_factura }}</strong></td><td>{{ \Carbon\Carbon::parse($factura->fecha_creacion)->format('d/m/Y H:i') }}</td><td>{{ config('roccocode.currency_symbol') }} {{ number_format((float)$factura->total, 2, ',', '.') }}</td><td class="text-end">
                            @if($predeterminada)
                                <form method="POST" action="{{ route('facturacion-digital.documentos.preparar', $factura) }}">@csrf<input type="hidden" name="integracion_fiscal_id" value="{{ $predeterminada->id }}"><button class="btn btn-sm btn-primary">Preparar</button></form>
                            @else
                                <span class="text-secondary-light text-sm">Configura una conexión</span>
                            @endif
                        </td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary-light py-4">No hay facturas de venta pendientes de preparación.</td></tr>
                    @endforelse
                </tbody></table></div></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card h-100"><div class="card-header"><h5 class="mb-1">Actividad fiscal reciente</h5><p class="text-secondary-light mb-0 text-sm">Trazabilidad separada por tienda.</p></div><div class="card-body">
                <div class="d-flex flex-column gap-3">
                    @forelse($documentos as $documento)
                        <a href="{{ route('facturacion-digital.documentos.show', $documento) }}" class="d-flex justify-content-between align-items-center gap-3 border rounded-3 p-3 text-decoration-none text-dark">
                            <div><strong>{{ $documento->numero_fiscal ?: $documento->numero_local ?: 'Documento' }}</strong><div class="text-secondary-light text-sm">{{ $documento->created_at->format('d/m/Y H:i') }}</div></div>
                            <span class="badge {{ $documento->estado === 'EMITIDA' ? 'bg-success-focus text-success-600' : ($documento->estado === 'RECHAZADA' ? 'bg-danger-focus text-danger-600' : 'bg-warning-focus text-warning-700') }}">{{ str_replace('_', ' ', $documento->estado) }}</span>
                        </a>
                    @empty
                        <div class="rocco-empty-state py-4"><i class="ri-file-list-3-line"></i><span>Sin documentos preparados.</span></div>
                    @endforelse
                </div>
            </div></div>
        </div>
    </div>
</div>

<div class="modal fade" id="nuevaConexion" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('facturacion-digital.integraciones.store') }}">@csrf
    <div class="modal-header"><div><h5 class="modal-title">Nueva conexión fiscal</h5><p class="text-secondary-light text-sm mb-0">Comienza siempre en ambiente de pruebas.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">@include('facturacion-digital.partials.form', ['integracion' => null])</div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar conexión</button></div>
</form></div></div></div>
@endsection
