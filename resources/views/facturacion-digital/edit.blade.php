@extends('layouts.master')
@section('titulo', 'Configurar proveedor fiscal')
@section('contenido')
<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjValidacion')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-24">
        <div><span class="rocco-eyebrow">FACTURACIÓN DIGITAL</span><h1 class="mb-1">{{ $integracion->nombre }}</h1><p class="text-secondary-light mb-0">{{ $integracion->proveedor?->nombre }} · {{ $integracion->ambiente }}</p></div>
        <a href="{{ route('facturacion-digital.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Volver</a>
    </div>

    <div class="row g-4">
        <div class="col-xl-8"><div class="card"><div class="card-header"><h5 class="mb-1">Parámetros de conexión</h5><p class="text-secondary-light mb-0 text-sm">Cambiar cualquier parámetro bloquea la emisión hasta realizar una nueva prueba.</p></div><div class="card-body">
            <form method="POST" action="{{ route('facturacion-digital.integraciones.update', $integracion) }}">@csrf @method('PUT')
                @include('facturacion-digital.partials.form', ['integracion' => $integracion, 'proveedores' => collect()])
                <div class="d-flex justify-content-end mt-4"><button class="btn btn-primary">Guardar configuración</button></div>
            </form>
        </div></div></div>
        <div class="col-xl-4">
            <div class="card mb-4"><div class="card-header"><h5 class="mb-0">Verificación</h5></div><div class="card-body">
                <div class="d-flex justify-content-between mb-3"><span>Estado</span><span class="badge {{ $integracion->estado === 'ACTIVA' ? 'bg-success-focus text-success-600' : 'bg-warning-focus text-warning-700' }}">{{ $integracion->estado }}</span></div>
                <p class="text-secondary-light text-sm">{{ $integracion->ultima_respuesta ?: 'Todavía no se ha probado esta conexión.' }}</p>
                <form method="POST" action="{{ route('facturacion-digital.integraciones.probar', $integracion) }}">@csrf<button class="btn btn-outline-primary w-100"><i class="ri-pulse-line me-1"></i>Probar conexión</button></form>
            </div></div>
            <div class="card"><div class="card-header"><h5 class="mb-0">Control de emisión</h5></div><div class="card-body">
                <p class="text-secondary-light text-sm">Solo puede habilitarse después de una prueba exitosa. Usa producción únicamente con autorización y credenciales reales.</p>
                <form method="POST" action="{{ route('facturacion-digital.integraciones.activar', $integracion) }}">@csrf
                    <div class="form-check form-switch mb-3"><input type="hidden" name="emision_habilitada" value="0"><input class="form-check-input" type="checkbox" role="switch" id="emision_habilitada" name="emision_habilitada" value="1" @checked($integracion->emision_habilitada) @disabled($integracion->estado !== 'ACTIVA')><label class="form-check-label" for="emision_habilitada">Permitir emisión</label></div>
                    <div class="form-check form-switch mb-3"><input type="hidden" name="predeterminada" value="0"><input class="form-check-input" type="checkbox" role="switch" id="predeterminada" name="predeterminada" value="1" @checked($integracion->predeterminada)><label class="form-check-label" for="predeterminada">Usar como predeterminada</label></div>
                    <button class="btn btn-primary w-100" @disabled($integracion->estado !== 'ACTIVA')>Actualizar estado</button>
                </form>
            </div></div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><h5 class="mb-1">Series y consecutivos</h5><p class="text-secondary-light text-sm mb-0">Registra las series autorizadas por el proveedor. El consecutivo nunca puede retroceder.</p></div>
        <div class="card-body">
            <form method="POST" action="{{ route('facturacion-digital.integraciones.series.store', $integracion) }}" class="row g-3 align-items-end">@csrf
                <div class="col-md-3"><label class="form-label">Documento</label><select class="form-select" name="tipo_documento"><option value="FACTURA">Factura</option><option value="NOTA_CREDITO">Nota de crédito</option><option value="NOTA_DEBITO">Nota de débito</option></select></div>
                <div class="col-md-3"><label class="form-label">Serie</label><input class="form-control text-uppercase" name="serie" placeholder="Ej. A01" required></div>
                <div class="col-md-3"><label class="form-label">Siguiente número</label><input class="form-control" type="number" min="1" name="siguiente_numero" value="1" required></div>
                <div class="col-md-3"><input type="hidden" name="activa" value="1"><button class="btn btn-outline-primary w-100">Guardar serie</button></div>
            </form>
            <div class="table-responsive mt-4"><table class="table mb-0"><thead><tr><th>Documento</th><th>Serie</th><th>Siguiente</th><th>Estado</th></tr></thead><tbody>
                @forelse($integracion->series as $serie)<tr><td>{{ str_replace('_', ' ', $serie->tipo_documento) }}</td><td><span class="rocco-code-pill">{{ $serie->serie }}</span></td><td>{{ $serie->siguiente_numero }}</td><td><span class="badge {{ $serie->activa ? 'bg-success-focus text-success-600' : 'bg-neutral-200 text-neutral-600' }}">{{ $serie->activa ? 'Activa' : 'Inactiva' }}</span></td></tr>@empty<tr><td colspan="4" class="text-center text-secondary-light py-3">No hay series configuradas. Algunos proveedores las asignan automáticamente.</td></tr>@endforelse
            </tbody></table></div>
        </div>
    </div>
</div>
@endsection
