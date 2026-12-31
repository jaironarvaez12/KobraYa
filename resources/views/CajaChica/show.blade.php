@extends('layouts.master')

@section('titulo', $cajaChica->nombre)

@section('contenido')
<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('caja-chica.index') }}" class="w-40-px h-40-px rounded-circle bg-neutral-100 d-inline-flex align-items-center justify-content-center text-primary-600" aria-label="Volver">
                <iconify-icon icon="solar:arrow-left-outline"></iconify-icon>
            </a>
            <div>
                <span class="text-sm text-secondary-light">Caja chica</span>
                <h5 class="fw-semibold mb-0">{{ $cajaChica->nombre }}</h5>
            </div>
        </div>
        <span class="rocco-country-badge"><span class="rocco-status-dot"></span> {{ $cajaChica->activa ? 'Fondo activo' : 'Fondo inactivo' }}</span>
    </div>

    @if (session('success'))
        <div class="alert alert-success radius-12">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger radius-12">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="row gy-4">
        <div class="col-xl-8">
            <section class="rocco-balance-card mb-24">
                <div>
                    <span>Saldo disponible</span>
                    <h2>{{ config('roccocode.currency_symbol') }} {{ number_format((float) $cajaChica->saldo_actual, 2, ',', '.') }}</h2>
                    <small>{{ $cajaChica->moneda }} · Actualizado {{ $cajaChica->updated_at->format('d/m/Y h:i A') }}</small>
                </div>
                <iconify-icon icon="solar:wallet-money-outline"></iconify-icon>
            </section>

            <div class="card">
                <div class="card-header">
                    <h6 class="mb-1">Historial de movimientos</h6>
                    <p class="text-sm text-secondary-light mb-0">Registro auditable de entradas, reposiciones y egresos.</p>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Movimiento</th>
                                    <th>Concepto</th>
                                    <th>Responsable</th>
                                    <th class="text-end">Monto</th>
                                    <th class="text-end">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($cajaChica->movimientos as $movimiento)
                                    <tr>
                                        <td><span class="text-sm">{{ $movimiento->fecha->format('d/m/Y h:i A') }}</span></td>
                                        <td>
                                            <span class="rocco-movement-badge {{ $movimiento->esEntrada() ? 'is-entry' : 'is-expense' }}">
                                                {{ ucfirst(strtolower($movimiento->tipo)) }}
                                            </span>
                                        </td>
                                        <td>
                                            <strong class="d-block text-sm">{{ $movimiento->concepto }}</strong>
                                            @if ($movimiento->referencia)
                                                <span class="text-xs text-secondary-light">Ref. {{ $movimiento->referencia }}</span>
                                            @endif
                                        </td>
                                        <td><span class="text-sm text-secondary-light">{{ $movimiento->creador?->name ?? 'Usuario' }}</span></td>
                                        <td class="text-end fw-semibold {{ $movimiento->esEntrada() ? 'text-success-main' : 'text-danger-main' }}">
                                            {{ $movimiento->esEntrada() ? '+' : '-' }} {{ config('roccocode.currency_symbol') }} {{ number_format((float) $movimiento->monto, 2, ',', '.') }}
                                        </td>
                                        <td class="text-end fw-semibold">{{ config('roccocode.currency_symbol') }} {{ number_format((float) $movimiento->saldo_nuevo, 2, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-secondary-light py-32">No hay movimientos registrados.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card rocco-sticky-card">
                <div class="card-header">
                    <h6 class="mb-1">Registrar movimiento</h6>
                    <p class="text-sm text-secondary-light mb-0">Todo movimiento actualiza el saldo y deja trazabilidad.</p>
                </div>
                <div class="card-body p-24">
                    <form method="POST" action="{{ route('caja-chica.movimientos.store', $cajaChica) }}">
                        @csrf
                        <div class="mb-16">
                            <label for="tipo" class="form-label fw-semibold text-sm">Tipo</label>
                            <select class="form-select radius-8" id="tipo" name="tipo" required>
                                <option value="EGRESO" @selected(old('tipo') === 'EGRESO')>Egreso</option>
                                <option value="REPOSICION" @selected(old('tipo') === 'REPOSICION')>Reposición</option>
                                <option value="INGRESO" @selected(old('tipo') === 'INGRESO')>Otro ingreso</option>
                            </select>
                        </div>
                        <div class="mb-16">
                            <label for="concepto" class="form-label fw-semibold text-sm">Concepto</label>
                            <input type="text" class="form-control radius-8" id="concepto" name="concepto" value="{{ old('concepto') }}" placeholder="Motivo del movimiento" required>
                        </div>
                        <div class="row gy-3 mb-16">
                            <div class="col-6">
                                <label for="monto" class="form-label fw-semibold text-sm">Monto</label>
                                <input type="number" class="form-control radius-8" id="monto" name="monto" value="{{ old('monto') }}" min="0.01" step="0.01" required>
                            </div>
                            <div class="col-6">
                                <label for="fecha" class="form-label fw-semibold text-sm">Fecha</label>
                                <input type="datetime-local" class="form-control radius-8" id="fecha" name="fecha" value="{{ old('fecha', now()->format('Y-m-d\TH:i')) }}" required>
                            </div>
                        </div>
                        <div class="mb-20">
                            <label for="referencia" class="form-label fw-semibold text-sm">Referencia</label>
                            <input type="text" class="form-control radius-8" id="referencia" name="referencia" value="{{ old('referencia') }}" placeholder="Factura, recibo o soporte">
                        </div>
                        @if ($cajaChica->limite_egreso)
                            <div class="alert alert-info radius-8 text-sm py-10 px-12">
                                Límite por egreso: {{ config('roccocode.currency_symbol') }} {{ number_format((float) $cajaChica->limite_egreso, 2, ',', '.') }}
                            </div>
                        @endif
                        <button type="submit" class="btn btn-primary w-100 py-12 radius-8">Guardar movimiento</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
