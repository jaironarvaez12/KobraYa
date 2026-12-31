@extends('layouts.master')
@section('titulo', 'Documento fiscal')
@section('contenido')
@php($snapshot = $documento->snapshot ?? [])
<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjValidacion')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-24">
        <div><span class="rocco-eyebrow">DOCUMENTO FISCAL</span><h1 class="mb-1">{{ $documento->numero_fiscal ?: $documento->numero_local ?: 'Documento preparado' }}</h1><p class="text-secondary-light mb-0">Creado {{ $documento->created_at->format('d/m/Y H:i') }}</p></div>
        <a href="{{ route('facturacion-digital.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Volver</a>
    </div>

    <div class="row g-4">
        <div class="col-xl-8"><div class="card"><div class="card-header d-flex justify-content-between align-items-center"><div><h5 class="mb-1">Resumen para emisión</h5><p class="text-secondary-light text-sm mb-0">Snapshot protegido de la factura interna.</p></div><span class="badge {{ $documento->estado === 'EMITIDA' ? 'bg-success-focus text-success-600' : ($documento->estado === 'RECHAZADA' ? 'bg-danger-focus text-danger-600' : 'bg-warning-focus text-warning-700') }}">{{ str_replace('_', ' ', $documento->estado) }}</span></div><div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-6"><div class="border rounded-3 p-3 h-100"><span class="text-secondary-light text-sm">Emisor</span><h6 class="mt-1">{{ data_get($snapshot, 'emisor.razon_social', 'Sin razón social') }}</h6><div>{{ data_get($snapshot, 'emisor.rif', 'RIF pendiente') }}</div><small class="text-secondary-light">{{ data_get($snapshot, 'emisor.direccion_fiscal') }}</small></div></div>
                <div class="col-md-6"><div class="border rounded-3 p-3 h-100"><span class="text-secondary-light text-sm">Receptor</span><h6 class="mt-1">{{ data_get($snapshot, 'receptor.nombre', 'Consumidor final') }}</h6><div>{{ data_get($snapshot, 'receptor.documento', 'Documento no indicado') }}</div><small class="text-secondary-light">{{ data_get($snapshot, 'receptor.direccion') }}</small></div></div>
            </div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Descripción</th><th class="text-end">Cantidad</th><th class="text-end">Precio</th><th class="text-end">Total</th></tr></thead><tbody>
                @forelse(data_get($snapshot, 'items', []) as $item)<tr><td><strong>{{ $item['nombre_articulo'] }}</strong><div class="text-secondary-light text-sm">{{ $item['referencia'] ?? $item['codigo_barra'] ?? '' }}</div></td><td class="text-end">{{ number_format((float)$item['cantidad'], 2, ',', '.') }}</td><td class="text-end">{{ number_format((float)$item['precio'], 2, ',', '.') }}</td><td class="text-end">{{ number_format((float)$item['total'], 2, ',', '.') }}</td></tr>@empty<tr><td colspan="4" class="text-center py-4">Sin líneas en la factura interna.</td></tr>@endforelse
            </tbody><tfoot><tr><th colspan="3" class="text-end">Impuesto</th><th class="text-end">{{ number_format((float)$documento->impuesto, 2, ',', '.') }}</th></tr><tr><th colspan="3" class="text-end">Total {{ $documento->moneda }}</th><th class="text-end fs-5">{{ number_format((float)$documento->total, 2, ',', '.') }}</th></tr></tfoot></table></div>
        </div></div></div>
        <div class="col-xl-4">
            <div class="card mb-4"><div class="card-header"><h5 class="mb-0">Proveedor</h5></div><div class="card-body"><div class="mb-2"><span class="text-secondary-light text-sm">Conexión</span><div class="fw-semibold">{{ $documento->integracion?->nombre }}</div></div><div class="mb-2"><span class="text-secondary-light text-sm">Número fiscal</span><div>{{ $documento->numero_fiscal ?: 'Pendiente' }}</div></div><div class="mb-3"><span class="text-secondary-light text-sm">Número de control</span><div>{{ $documento->numero_control ?: 'Pendiente' }}</div></div>
                @if($documento->ultimo_error)<div class="alert alert-danger text-sm">{{ $documento->ultimo_error }}</div>@endif
                @if($documento->estado !== 'EMITIDA')<form method="POST" action="{{ route('facturacion-digital.documentos.emitir', $documento) }}" onsubmit="return confirm('¿Enviar este documento al proveedor fiscal? La operación utilizará una clave idempotente para evitar duplicados.')">@csrf<button class="btn btn-primary w-100" @disabled(!$documento->integracion?->emision_habilitada)>{{ in_array($documento->estado, ['RECHAZADA','CONTINGENCIA']) ? 'Reintentar emisión' : 'Emitir documento' }}</button></form>@endif
                @if(!$documento->integracion?->emision_habilitada)<p class="text-warning-700 text-sm mt-2 mb-0">La conexión todavía no permite emisiones.</p>@endif
            </div></div>
            <div class="card"><div class="card-header"><h5 class="mb-0">Bitácora</h5></div><div class="card-body"><div class="d-flex flex-column gap-3">@foreach($documento->eventos as $evento)<div class="border-start border-primary ps-3"><div class="fw-semibold text-sm">{{ str_replace('_', ' ', $evento->tipo) }}</div><div class="text-secondary-light text-sm">{{ $evento->mensaje }}</div><small>{{ $evento->created_at?->format('d/m/Y H:i:s') }}</small></div>@endforeach</div></div></div>
        </div>
    </div>
</div>
@endsection
