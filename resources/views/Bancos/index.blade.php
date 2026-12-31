@extends('layouts.master')
@section('titulo', 'Cuentas bancarias')
@section('body-class', 'rocco-insights-page')
@section('contenido')
<div class="dashboard-main-body rocco-treasury">
    <x-operacion-encabezado area="Finanzas" titulo="Cuentas bancarias" descripcion="Controla los cobros recibidos, los retiros y el saldo registrado de cada cuenta.">
        <a href="{{ route('metodos_pagos.index') }}" class="btn btn-outline-primary">Vincular métodos de pago</a>
    </x-operacion-encabezado>
    @include('mensajes.MsjExitoso') @include('mensajes.MsjValidacion')
    <div class="rocco-bank-grid">
        @forelse ($cuentas as $cuenta)
            <a href="{{ route('bancos.show', $cuenta) }}" class="rocco-bank-card {{ $cuenta->activa ? '' : 'is-inactive' }}">
                <div class="rocco-bank-card__top"><span class="rocco-bank-icon"><i class="ri-bank-line" aria-hidden="true"></i></span><span>{{ $cuenta->moneda }} · {{ $cuenta->activa ? 'Activa' : 'Inactiva' }}</span></div>
                <h2>{{ $cuenta->nombre }}</h2><p>{{ $cuenta->banco }} @if($cuenta->numero) · •••• {{ substr($cuenta->numero, -4) }} @endif</p>
                <small>Saldo registrado</small><strong class="rocco-bank-balance">{{ $cuenta->moneda }} {{ number_format($cuenta->saldo, 2, ',', '.') }}</strong>
                <div class="rocco-bank-card__bottom"><span>Cobros recibidos este mes<br><b>{{ $cuenta->moneda }} {{ number_format($cobros[$cuenta->id] ?? 0, 2, ',', '.') }}</b></span><i class="ri-arrow-right-line" aria-hidden="true"></i></div>
            </a>
        @empty
            <div class="rocco-insights-panel p-4"><h2>Registra tu primera cuenta</h2><p>Ingresa el saldo que tienes hoy y vincula tus métodos de pago. Los cobros anteriores no se cargarán automáticamente.</p></div>
        @endforelse
    </div>
    <p class="rocco-profit-help">Los saldos se calculan con las operaciones registradas aquí; no se consultan al banco. Los cobros del mes son entradas confirmadas, antes de sus reversos. Cada moneda se conserva por separado.</p>
    @if (auth()->user()->puedeAccederRuta('bancos.store', 'POST'))
    <section class="rocco-insights-panel"><header><h2>Nueva cuenta bancaria</h2><p>El saldo inicial debe incluir los movimientos anteriores que ya aparecen en tu banco.</p></header><div class="p-4">
        <form action="{{ route('bancos.store') }}" method="POST">@csrf
            <input type="hidden" name="clave_idempotencia" value="{{ old('clave_idempotencia', (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="row g-3">
                <div class="col-md-6"><label for="nombre" class="form-label">Nombre de la cuenta *</label><input id="nombre" name="nombre" value="{{ old('nombre') }}" class="form-control" maxlength="100" placeholder="Ej. Venezuela principal" required></div>
                <div class="col-md-6"><label for="banco" class="form-label">Banco *</label><input id="banco" name="banco" value="{{ old('banco') }}" class="form-control" maxlength="120" required></div>
                <div class="col-md-6"><label for="numero" class="form-label">Número de cuenta</label><input id="numero" name="numero" value="{{ old('numero') }}" class="form-control" maxlength="80"></div>
                <div class="col-md-6"><label for="titular" class="form-label">Titular</label><input id="titular" name="titular" value="{{ old('titular') }}" class="form-control" maxlength="150"></div>
                <div class="col-md-6"><label for="moneda" class="form-label">Moneda *</label><select id="moneda" name="moneda" class="form-select" required>@foreach($monedas as $moneda)<option value="{{ $moneda->abreviatura_moneda }}" @selected(old('moneda') === $moneda->abreviatura_moneda)>{{ $moneda->abreviatura_moneda }} · {{ $moneda->nombre_moneda }}</option>@endforeach</select></div>
                <div class="col-md-6"><label for="saldo_inicial" class="form-label">Saldo inicial *</label><input type="number" step="0.01" min="0" id="saldo_inicial" name="saldo_inicial" value="{{ old('saldo_inicial', 0) }}" class="form-control" required></div>
            </div>
            <div class="text-end mt-4"><button class="btn btn-primary">Crear cuenta</button></div>
        </form>
    </div></section>
    @endif
</div>
@endsection
