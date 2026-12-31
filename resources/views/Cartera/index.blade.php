@extends('layouts.master')

@php
    $esCobrar = $tipo === 'COBRAR';
    $titulo = $esCobrar ? 'Cuentas por cobrar' : 'Cuentas por pagar';
    $tercero = $esCobrar ? 'Cliente' : 'Proveedor';
    $rutaBase = $esCobrar ? 'cartera.cobrar' : 'cartera.pagar';
@endphp

@section('titulo', $titulo)

@section('contenido')
<div class="dashboard-main-body rocco-operation">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjValidacion')

    <x-operacion-encabezado area="Finanzas" :titulo="$titulo" :descripcion="$esCobrar ? 'Consulta quién te debe, cuánto falta por cobrar y cuándo vence cada cuenta.' : 'Consulta qué debes a tus proveedores y qué pagos están próximos a vencer.'">
            @if(auth()->user()->puedeUsarModulo('reportes.ver'))
                <a class="btn btn-outline-primary" href="{{ route('reportes.cartera.index', $esCobrar ? 'cobrar' : 'pagar') }}">Antigüedad de saldos</a>
            @endif
            <form method="POST" action="{{ route('cartera.sincronizar') }}">@csrf
                <button class="btn btn-outline-primary" title="Incorpora saldos pendientes de ventas y compras existentes">
                    <iconify-icon icon="solar:refresh-outline" class="me-1"></iconify-icon> Sincronizar saldos
                </button>
            </form>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevaCuenta">
                <i class="ri-add-line me-1"></i> Nueva cuenta
            </button>
    </x-operacion-encabezado>

    <div class="row gy-4 mb-24">
        @forelse($resumen as $fila)
            <div class="col-xl-4 col-md-6">
                <div class="rocco-kpi {{ $esCobrar ? 'rocco-kpi--cyan' : 'rocco-kpi--purple' }} h-100">
                    <div class="d-flex justify-content-between gap-3">
                        <div>
                            <span class="text-secondary-light text-sm">Saldo pendiente · {{ $fila->moneda }}</span>
                            <h4 class="mt-6 mb-8">{{ $fila->moneda }} {{ number_format((float)$fila->saldo, 2, ',', '.') }}</h4>
                            <span class="text-sm {{ (float)$fila->vencido > 0 ? 'text-danger-600' : 'text-success-600' }}">
                                Vencido: {{ number_format((float)$fila->vencido, 2, ',', '.') }} · {{ $fila->documentos }} documentos
                            </span>
                        </div>
                        <span class="rocco-kpi__icon"><iconify-icon icon="{{ $esCobrar ? 'solar:hand-money-outline' : 'solar:bill-list-outline' }}"></iconify-icon></span>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="alert rocco-info-banner mb-0"><i class="ri-information-line"></i><div><strong>No hay saldos abiertos.</strong><br><span>Puedes registrar una cuenta manual o sincronizar las operaciones existentes.</span></div></div></div>
        @endforelse
    </div>

    <div class="card basic-data-table rocco-operation-list">
        <div class="card-header">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-lg-5">
                    <label class="form-label" for="cartera-buscar">Buscar documento o {{ strtolower($tercero) }}</label>
                    <input type="search" id="cartera-buscar" class="form-control" name="buscar" value="{{ request('buscar') }}" placeholder="Número o nombre">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label" for="cartera-estado">Estado</label>
                    <select id="cartera-estado" class="form-select" name="estado">
                        <option value="">Todos</option>
                        @foreach(['PENDIENTE' => 'Pendiente', 'VENCIDA' => 'Vencida', 'PAGADA' => 'Pagada'] as $valor => $texto)
                            <option value="{{ $valor }}" @selected(request('estado') === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label" for="cartera-moneda">Moneda</label>
                    <select id="cartera-moneda" class="form-select" name="moneda"><option value="">Todas</option>@foreach($monedas as $m)<option value="{{ $m->abreviatura_moneda }}" @selected(request('moneda') === $m->abreviatura_moneda)>{{ $m->abreviatura_moneda }}</option>@endforeach</select>
                </div>
                <div class="col-lg-3 col-md-4 d-flex gap-2">
                    <button class="btn btn-outline-primary flex-grow-1">Filtrar</button>
                    <a class="btn btn-light" href="{{ route($rutaBase.'.index') }}">Limpiar</a>
                </div>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead><tr><th>Documento</th><th>{{ $tercero }}</th><th>Emisión</th><th>Vence</th><th class="text-end">Original</th><th class="text-end">Saldo</th><th>Estado</th><th class="text-end">Acción</th></tr></thead>
                    <tbody>
                    @forelse($cuentas as $cuenta)
                        @php $nombre = $esCobrar ? $cuenta->cliente?->nombre_cliente : $cuenta->proveedor?->nombre_proveedor; @endphp
                        <tr>
                            <td><strong>{{ $cuenta->numero_documento }}</strong><br><span class="text-xs text-secondary-light">{{ $cuenta->origen_tipo }}</span></td>
                            <td>{{ $nombre ?: 'Sin identificar' }}</td>
                            <td>{{ $cuenta->fecha_emision->format('d/m/Y') }}</td>
                            <td class="{{ $cuenta->esta_vencida ? 'text-danger-600 fw-semibold' : '' }}">{{ $cuenta->fecha_vencimiento->format('d/m/Y') }}</td>
                            <td class="text-end">{{ $cuenta->moneda }} {{ number_format((float)$cuenta->monto_original, 2, ',', '.') }}</td>
                            <td class="text-end fw-semibold">{{ $cuenta->moneda }} {{ number_format((float)$cuenta->saldo, 2, ',', '.') }}</td>
                            <td><span class="badge {{ (float)$cuenta->saldo <= 0 ? 'bg-success-focus text-success-600' : ($cuenta->esta_vencida ? 'bg-danger-focus text-danger-600' : 'bg-warning-focus text-warning-700') }}">{{ (float)$cuenta->saldo <= 0 ? 'PAGADA' : ($cuenta->esta_vencida ? 'VENCIDA' : 'PENDIENTE') }}</span></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route($rutaBase.'.show', $cuenta) }}">Ver estado</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="rocco-empty-state py-32"><iconify-icon icon="solar:document-text-outline"></iconify-icon><span>No hay cuentas que coincidan con los filtros.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($cuentas->hasPages())<div class="card-footer">{{ $cuentas->links() }}</div>@endif
    </div>
</div>

<div class="modal fade" id="nuevaCuenta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route($rutaBase.'.store') }}">@csrf
            <div class="modal-header"><div><span class="rocco-eyebrow">NUEVO DOCUMENTO</span><h5 class="modal-title">Registrar {{ strtolower($titulo) }}</h5></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><div class="row g-3">
                <div class="col-md-7"><label class="form-label">{{ $tercero }} *</label><select class="form-select" name="{{ $llaveTercero }}" required><option value="">Selecciona una opción</option>@foreach($terceros as $item)<option value="{{ $item->{$llaveTercero} }}" @selected(old($llaveTercero) == $item->{$llaveTercero})>{{ $item->{$campoNombre} }}</option>@endforeach</select></div>
                <div class="col-md-5"><label class="form-label">Número de documento *</label><input class="form-control" name="numero_documento" value="{{ old('numero_documento') }}" required maxlength="80"></div>
                <div class="col-md-4"><label class="form-label">Fecha de emisión *</label><input type="date" class="form-control" name="fecha_emision" value="{{ old('fecha_emision', now()->toDateString()) }}" required></div>
                <div class="col-md-4"><label class="form-label">Fecha de vencimiento *</label><input type="date" class="form-control" name="fecha_vencimiento" value="{{ old('fecha_vencimiento', now()->addDays(30)->toDateString()) }}" required></div>
                <div class="col-md-4"><label class="form-label">Moneda *</label><select class="form-select" name="moneda" id="monedaCuenta" required>@foreach($monedas as $m)<option value="{{ $m->abreviatura_moneda }}" data-tasa="{{ $m->tasa_cambio }}" @selected(old('moneda') === $m->abreviatura_moneda || (!old('moneda') && $m->es_principal))>{{ $m->abreviatura_moneda }} · {{ $m->nombre_moneda }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Monto original *</label><input type="number" step="0.01" min="0.01" class="form-control" name="monto_original" value="{{ old('monto_original') }}" required></div>
                <div class="col-md-6"><label class="form-label">Tasa aplicada *</label><input type="number" step="0.00000001" min="0.00000001" class="form-control" id="tasaCuenta" name="tasa_cambio" value="{{ old('tasa_cambio', 1) }}" required><small class="text-secondary-light">Se conserva con el documento para auditoría.</small></div>
                <div class="col-12"><label class="form-label">Descripción</label><textarea class="form-control" rows="3" name="descripcion" maxlength="1000">{{ old('descripcion') }}</textarea></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar cuenta</button></div>
        </form>
    </div></div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const moneda = document.getElementById('monedaCuenta');
    const tasa = document.getElementById('tasaCuenta');
    const actualizar = () => { if (moneda?.selectedOptions[0]?.dataset.tasa) tasa.value = moneda.selectedOptions[0].dataset.tasa; };
    moneda?.addEventListener('change', actualizar);
    @if($errors->any()) bootstrap.Modal.getOrCreateInstance(document.getElementById('nuevaCuenta')).show(); @endif
});
</script>
@endsection
