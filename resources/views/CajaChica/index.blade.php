@extends('layouts.master')

@section('titulo', 'Caja chica')

@section('contenido')
<div class="dashboard-main-body rocco-operation">
    <x-operacion-encabezado area="Finanzas" titulo="Caja chica" descripcion="Consulta los fondos para gastos menores y registra sus movimientos.">
        <span class="rocco-country-badge">
            <iconify-icon icon="solar:wallet-money-outline"></iconify-icon>
            Moneda base: {{ config('roccocode.currency') }}
        </span>
    </x-operacion-encabezado>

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
            <div class="row gy-4 mb-24">
                <div class="col-md-6">
                    <div class="rocco-kpi rocco-kpi--cyan">
                        <div class="d-flex align-items-center justify-content-between gap-3">
                            <div>
                                <span class="text-secondary-light text-sm">Fondos disponibles</span>
                                <h4 class="mb-0 mt-4">{{ config('roccocode.currency_symbol') }} {{ number_format((float) $cajas->sum('saldo_actual'), 2, ',', '.') }}</h4>
                            </div>
                            <span class="rocco-kpi__icon"><iconify-icon icon="solar:wallet-2-outline"></iconify-icon></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="rocco-kpi rocco-kpi--purple">
                        <div class="d-flex align-items-center justify-content-between gap-3">
                            <div>
                                <span class="text-secondary-light text-sm">Cajas activas</span>
                                <h4 class="mb-0 mt-4">{{ $cajas->where('activa', true)->count() }}</h4>
                            </div>
                            <span class="rocco-kpi__icon"><iconify-icon icon="solar:safe-square-outline"></iconify-icon></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <h6 class="mb-1">Fondos registrados</h6>
                        <p class="text-sm text-secondary-light mb-0">Cada caja mantiene su saldo y trazabilidad de forma independiente.</p>
                    </div>
                </div>
                <div class="card-body p-24">
                    <div class="row gy-3">
                        @forelse ($cajas as $caja)
                            <div class="col-md-6">
                                <a href="{{ route('caja-chica.show', $caja) }}" class="rocco-fund-card">
                                    <div class="d-flex align-items-start justify-content-between gap-3">
                                        <div>
                                            <span class="rocco-fund-card__status">{{ $caja->activa ? 'Activa' : 'Inactiva' }}</span>
                                            <h6 class="mt-10 mb-4">{{ $caja->nombre }}</h6>
                                            <span class="text-sm text-secondary-light">{{ $caja->movimientos_count }} movimientos</span>
                                        </div>
                                        <iconify-icon icon="solar:alt-arrow-right-linear" class="text-xl text-primary-600"></iconify-icon>
                                    </div>
                                    <div class="rocco-fund-card__balance">
                                        <span>Saldo disponible</span>
                                        <strong>{{ config('roccocode.currency_symbol') }} {{ number_format((float) $caja->saldo_actual, 2, ',', '.') }}</strong>
                                    </div>
                                </a>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="text-center py-32">
                                    <iconify-icon icon="solar:wallet-money-outline" class="text-4xl text-primary-600"></iconify-icon>
                                    <h6 class="mt-12 mb-4">Aún no hay cajas chicas</h6>
                                    <p class="text-secondary-light mb-0">Crea el primer fondo operativo con el formulario.</p>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card rocco-sticky-card">
                <div class="card-header">
                    <h6 class="mb-1">Nueva caja chica</h6>
                    <p class="text-sm text-secondary-light mb-0">Crea un fondo para gastos menores y reposiciones.</p>
                </div>
                <div class="card-body p-24">
                    <form method="POST" action="{{ route('caja-chica.store') }}">
                        @csrf
                        <div class="mb-16">
                            <label for="nombre" class="form-label fw-semibold text-sm">Nombre</label>
                            <input type="text" class="form-control radius-8" id="nombre" name="nombre" value="{{ old('nombre') }}" placeholder="Ej. Gastos administrativos" required>
                        </div>
                        <div class="mb-16">
                            <label for="saldo_inicial" class="form-label fw-semibold text-sm">Saldo inicial ({{ config('roccocode.currency_symbol') }})</label>
                            <input type="number" class="form-control radius-8" id="saldo_inicial" name="saldo_inicial" value="{{ old('saldo_inicial', 0) }}" min="0" step="0.01">
                        </div>
                        <div class="mb-20">
                            <label for="limite_egreso" class="form-label fw-semibold text-sm">Límite por egreso</label>
                            <input type="number" class="form-control radius-8" id="limite_egreso" name="limite_egreso" value="{{ old('limite_egreso') }}" min="0.01" step="0.01" placeholder="Opcional">
                            <span class="text-xs text-secondary-light mt-1 d-block">Ayuda a controlar gastos individuales.</span>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-12 radius-8">
                            <iconify-icon icon="solar:add-circle-outline" class="me-1"></iconify-icon>
                            Crear caja chica
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
