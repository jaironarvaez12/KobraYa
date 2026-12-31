@extends('layouts.master')

@php
    $esCobrar = $tipo === 'COBRAR';
    $titulo = $esCobrar ? 'Cuenta por cobrar' : 'Cuenta por pagar';
    $rutaBase = $esCobrar ? 'cartera.cobrar' : 'cartera.pagar';
    $nombre = $esCobrar ? $cuenta->cliente?->nombre_cliente : $cuenta->proveedor?->nombre_proveedor;
    $reversados = $cuenta->movimientos->where('tipo', 'REVERSO')->pluck('movimiento_reversado_id')->filter();
@endphp

@section('titulo', $titulo)

@section('contenido')
<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjValidacion')

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div><span class="rocco-eyebrow">ESTADO DE CUENTA</span><h5 class="mb-1">{{ $cuenta->numero_documento }}</h5><p class="text-secondary-light mb-0">{{ $nombre }}</p></div>
        <a href="{{ route($rutaBase.'.index') }}" class="btn btn-light"><i class="ri-arrow-left-line me-1"></i> Volver a {{ strtolower($titulo) }}s</a>
    </div>

    <div class="row gy-4">
        <div class="col-xl-8">
            <div class="row gy-4 mb-24">
                <div class="col-md-4"><div class="rocco-kpi rocco-kpi--cyan h-100"><span class="text-secondary-light text-sm">Monto original</span><h5 class="mt-6 mb-0">{{ $cuenta->moneda }} {{ number_format((float)$cuenta->monto_original, 2, ',', '.') }}</h5></div></div>
                <div class="col-md-4"><div class="rocco-kpi rocco-kpi--purple h-100"><span class="text-secondary-light text-sm">Saldo pendiente</span><h5 class="mt-6 mb-0">{{ $cuenta->moneda }} {{ number_format((float)$cuenta->saldo, 2, ',', '.') }}</h5></div></div>
                <div class="col-md-4"><div class="rocco-kpi h-100"><span class="text-secondary-light text-sm">Vencimiento</span><h5 class="mt-6 mb-2 {{ $cuenta->esta_vencida ? 'text-danger-600' : '' }}">{{ $cuenta->fecha_vencimiento->format('d/m/Y') }}</h5><span class="badge {{ $cuenta->estado === 'PAGADA' ? 'bg-success-focus text-success-600' : ($cuenta->esta_vencida ? 'bg-danger-focus text-danger-600' : 'bg-warning-focus text-warning-700') }}">{{ $cuenta->esta_vencida ? 'VENCIDA' : $cuenta->estado }}</span></div></div>
            </div>

            <div class="card basic-data-table">
                <div class="card-header"><h6 class="mb-1">Movimientos</h6><p class="text-sm text-secondary-light mb-0">Los abonos no se eliminan: cualquier corrección queda registrada mediante un reverso.</p></div>
                <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0 align-middle">
                    <thead><tr><th>Fecha</th><th>Tipo</th><th>Medio / referencia</th><th>Responsable</th><th class="text-end">Monto</th><th class="text-end">Saldo</th><th class="text-end">Acción</th></tr></thead>
                    <tbody>
                    @foreach($cuenta->movimientos as $movimiento)
                        <tr>
                            <td>{{ $movimiento->fecha->format('d/m/Y H:i') }}</td>
                            <td><span class="badge {{ $movimiento->tipo === 'REVERSO' ? 'bg-danger-focus text-danger-600' : ($movimiento->tipo === 'ABONO' ? 'bg-success-focus text-success-600' : 'bg-primary-focus text-primary-600') }}">{{ $movimiento->tipo }}</span></td>
                            <td>{{ $movimiento->metodoPago?->nombre_metodo ?: '—' }}@if($movimiento->referencia)<br><span class="text-xs text-secondary-light">{{ $movimiento->referencia }}</span>@endif</td>
                            <td>{{ $movimiento->creador?->name ?: 'Sistema' }}</td>
                            <td class="text-end">{{ $cuenta->moneda }} {{ number_format((float)$movimiento->monto, 2, ',', '.') }}@if((float)$movimiento->igtf_monto > 0)<small class="d-block text-secondary-light">IGTF adicional: {{ $cuenta->moneda }} {{ number_format((float)$movimiento->igtf_monto,2,',','.') }} · Cobrado: {{ number_format((float)$movimiento->monto+(float)$movimiento->igtf_monto,2,',','.') }}</small>@endif</td>
                            <td class="text-end fw-semibold">{{ $cuenta->moneda }} {{ number_format((float)$movimiento->saldo_nuevo, 2, ',', '.') }}</td>
                            <td class="text-end">
                                @if($movimiento->tipo === 'ABONO' && !$reversados->contains($movimiento->id))
                                    <form method="POST" action="{{ route('cartera.movimientos.reversar', $movimiento) }}" onsubmit="return confirm('¿Reversar este abono? El saldo pendiente aumentará y la acción quedará auditada.')">@csrf<button class="btn btn-sm btn-outline-danger">Reversar</button></form>
                                @else<span class="text-secondary-light">—</span>@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div></div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card mb-24">
                <div class="card-header"><h6 class="mb-0">Datos del documento</h6></div>
                <div class="card-body">
                    <dl class="row mb-0 gy-3">
                        <dt class="col-5 text-secondary-light">Tercero</dt><dd class="col-7 fw-semibold">{{ $nombre }}</dd>
                        <dt class="col-5 text-secondary-light">Origen</dt><dd class="col-7">{{ $cuenta->origen_tipo }}</dd>
                        <dt class="col-5 text-secondary-light">Emisión</dt><dd class="col-7">{{ $cuenta->fecha_emision->format('d/m/Y') }}</dd>
                        <dt class="col-5 text-secondary-light">Moneda</dt><dd class="col-7">{{ $cuenta->moneda }}</dd>
                        <dt class="col-5 text-secondary-light">Tasa</dt><dd class="col-7">{{ number_format((float)$cuenta->tasa_cambio, 8, ',', '.') }}</dd>
                    </dl>
                    @if($cuenta->descripcion)<hr><p class="text-sm mb-0">{{ $cuenta->descripcion }}</p>@endif
                </div>
            </div>

            @if((float)$cuenta->saldo > 0)
            <div class="card">
                <div class="card-header"><h6 class="mb-1">Registrar {{ $esCobrar ? 'cobro' : 'pago' }}</h6><p class="text-sm text-secondary-light mb-0">El saldo y la operación de origen se actualizarán juntos.</p></div>
                <div class="card-body"><form method="POST" action="{{ route($rutaBase.'.abonos.store', $cuenta) }}">@csrf
                    <input type="hidden" name="clave_idempotencia" value="{{ $claveIdempotencia }}">
                    <div class="mb-16"><label class="form-label">Monto *</label><div class="input-group"><span class="input-group-text">{{ $cuenta->moneda }}</span><input type="number" step="0.01" min="0.01" max="{{ $cuenta->saldo }}" name="monto" value="{{ old('monto') }}" class="form-control" required></div></div>
                    <div class="mb-16"><label class="form-label">Fecha · Caracas *</label><input type="datetime-local" name="fecha" value="{{ old('fecha', now('America/Caracas')->format('Y-m-d\TH:i')) }}" class="form-control" required></div>
                    <div class="mb-16"><label class="form-label">Método de pago</label><select name="id_metodo" class="form-select"><option value="">Sin especificar</option>@foreach($metodos as $metodo)<option data-igtf="{{ $esCobrar && $metodo->aplica_igtf && \App\Models\ConfiguracionOperativa::paraEmpresa((int) session('empresa_actual'))->igtf_activo ? \App\Models\ConfiguracionOperativa::paraEmpresa((int) session('empresa_actual'))->igtf_porcentaje : 0 }}" value="{{ $metodo->id_metodo }}" @selected(old('id_metodo') == $metodo->id_metodo)>{{ $metodo->nombre_metodo }}</option>@endforeach</select></div>
                    <div class="mb-16"><label class="form-label" for="sesion-caja">Caja para efectivo</label><select id="sesion-caja" name="id_historial_caja" class="form-select"><option value="">Sin vincular a una sesión</option>@foreach($sesionesCaja as $sesionCaja)<option value="{{ $sesionCaja->getKey() }}">{{ $sesionCaja->caja->nombre_caja }} · Sesión #{{ $sesionCaja->getKey() }}</option>@endforeach</select><small class="text-secondary-light">Si el efectivo entra o sale de una caja abierta, selecciónala para incluirlo en su cierre. Los pagos electrónicos actualizan la cuenta del método elegido.</small></div>
                    <div class="mb-16"><label class="form-label">Referencia</label><input name="referencia" value="{{ old('referencia') }}" maxlength="120" class="form-control" placeholder="Transferencia, recibo u operación"></div>
                    <div class="mb-20"><label class="form-label">Observaciones</label><textarea name="observaciones" maxlength="1000" rows="3" class="form-control">{{ old('observaciones') }}</textarea></div>
                    @if($esCobrar)<p class="alert alert-info text-sm" data-igtf-abono hidden></p>@endif
                    <button class="btn btn-primary w-100">Aplicar {{ $esCobrar ? 'cobro' : 'pago' }}</button>
                </form></div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded',()=>{const salida=document.querySelector('[data-igtf-abono]');if(!salida)return;const metodo=document.querySelector('select[name="id_metodo"]'),monto=document.querySelector('input[name="monto"]');const mostrar=()=>{const tasa=Number(metodo.selectedOptions[0]?.dataset.igtf||0),base=Math.max(0,Number(monto.value)||0),impuesto=Math.round(base*tasa)/100;salida.hidden=impuesto<=0;salida.textContent='IGTF adicional: '+impuesto.toFixed(2)+' · Total a cobrar: '+(base+impuesto).toFixed(2)+' {{ $cuenta->moneda }}. El abono al saldo será '+base.toFixed(2)+'.';};metodo.addEventListener('change',mostrar);monto.addEventListener('input',mostrar);mostrar();});
</script>
@endpush
