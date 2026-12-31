@extends('layouts.master')

@php
    $cliente = $cliente ?? null;
    $titulo = $cliente ? 'Editar cliente' : 'Nuevo cliente';
    $tipos = ['Persona Fisica' => 'Persona natural', 'Empresa' => 'Empresa'];
    $documentos = [
        1 => 'CF', 2 => 'Cédula', 3 => 'CIF', 4 => 'CUIL', 5 => 'CUIT', 6 => 'DNI', 7 => 'DPI',
        8 => 'NIE', 9 => 'NIF', 10 => 'NIT', 11 => 'Pasaporte', 12 => 'RFC', 13 => 'RIF',
        14 => 'RNC', 15 => 'RTN', 16 => 'RUC', 17 => 'RUN', 18 => 'RUT', 19 => 'VAT',
    ];
    $avanzados = ['fecha_nacimiento', 'pais', 'ciudad', 'telefono2', 'direccion2', 'idioma',
        'id_tarifa', 'id_grupo', 'id_metodo', 'dias', 'riesgo_maximo', 'id_agente', 'id_serie',
        'regimen', 'excepcion', 'retencion'];
@endphp

@section('titulo', $titulo)

@section('contenido')
<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjError')
    @include('mensajes.MsjValidacion')

    <x-operacion-encabezado area="Ventas" :titulo="$titulo" descripcion="Los campos con asterisco son obligatorios.">
        <a href="{{ route('clientes.index') }}" class="btn rocco-btn-secondary">Volver a clientes</a>
    </x-operacion-encabezado>

    <form method="POST" action="{{ $cliente ? route('clientes.update', $cliente) : route('clientes.store') }}" class="rocco-simple-form">
        @csrf
        @if ($cliente)
            @method('PUT')
        @endif

        <div class="rocco-simple-form__body">
            <section class="rocco-simple-form__section">
                <div class="rocco-simple-form__heading"><h2>Datos del cliente</h2></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nombre_cliente" class="form-label">Nombre o razón social @unless($cliente)<span class="text-danger">*</span>@endunless</label>
                        <input type="text" class="form-control" id="nombre_cliente" name="nombre_cliente"
                            value="{{ old('nombre_cliente', $cliente?->nombre_cliente) }}" maxlength="250" @if($cliente) readonly @else required autofocus @endif>
                    </div>
                    <div class="col-md-6">
                        <label for="tipo" class="form-label">Tipo de cliente @unless($cliente)<span class="text-danger">*</span>@endunless</label>
                        @if ($cliente)
                            <input type="text" class="form-control" id="tipo" value="{{ $tipos[$cliente->tipo] ?? $cliente->tipo }}" readonly>
                        @else
                            <select class="form-select" id="tipo" name="tipo" required>
                                @foreach ($tipos as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label for="id_documento" class="form-label">Documento @unless($cliente)<span class="text-danger">*</span>@endunless</label>
                        @if ($cliente)
                            <input type="text" class="form-control" id="id_documento" value="{{ $documentos[$cliente->id_documento] ?? $cliente->id_documento }}" readonly>
                        @else
                            <select class="form-select" id="id_documento" name="id_documento" required>
                                @foreach ([13, 2, 11] as $codigo)
                                    <option value="{{ $codigo }}" @selected(old('id_documento', 13) == $codigo)>{{ $documentos[$codigo] }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="col-md-8">
                        <label for="dni" class="form-label">Número de documento @unless($cliente)<span class="text-danger">*</span>@endunless</label>
                        <input type="text" class="form-control" id="dni" name="dni" value="{{ old('dni', $cliente?->dni) }}"
                            maxlength="250" @if($cliente) readonly @else required @endif>
                    </div>
                    <div class="col-12">
                        <label for="direccion" class="form-label">Dirección fiscal <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="direccion" name="direccion"
                            value="{{ old('direccion', $cliente?->direccion) }}" maxlength="250" required>
                    </div>
                    <div class="col-md-6">
                        <label for="correo" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="correo" name="correo"
                            value="{{ old('correo', $cliente?->correo) }}" maxlength="250">
                    </div>
                    <div class="col-md-6">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="tel" class="form-control" id="telefono" name="telefono"
                            value="{{ old('telefono', $cliente?->telefono) }}" maxlength="250">
                    </div>
                </div>
            </section>

            <section class="rocco-simple-form__section">
                <details class="rocco-advanced" @if($errors->hasAny($avanzados)) open @endif>
                    <summary><span><iconify-icon icon="solar:tuning-2-outline" aria-hidden="true"></iconify-icon> Opciones avanzadas</span></summary>
                    <div class="rocco-advanced__body">
                        <h3 class="h6 mb-3">Datos adicionales</h3>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="fecha_nacimiento" class="form-label">Fecha de nacimiento o de registro</label>
                                <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento"
                                    value="{{ old('fecha_nacimiento', $cliente?->fecha_nacimiento) }}">
                            </div>
                            @foreach (['pais' => 'País', 'ciudad' => 'Ciudad', 'telefono2' => 'Teléfono alternativo', 'direccion2' => 'Dirección de envío', 'idioma' => 'Idioma'] as $campo => $etiqueta)
                                <div class="col-md-4">
                                    <label for="{{ $campo }}" class="form-label">{{ $etiqueta }}</label>
                                    <input type="{{ $campo === 'telefono2' ? 'tel' : 'text' }}" class="form-control"
                                        id="{{ $campo }}" name="{{ $campo }}" value="{{ old($campo, $cliente?->{$campo}) }}" maxlength="250">
                                </div>
                            @endforeach
                        </div>

                        <h3 class="h6 mt-4 mb-3">Condiciones comerciales</h3>
                        <div class="row g-3">
                            @foreach ([
                                ['id_tarifa', 'Tarifa', $tarifas, 'id_tarifa', 'nombre_tarifa', 'Sin tarifa especial'],
                                ['id_grupo', 'Grupo', $grupos, 'id_grupo_cliente', 'nombre_grupo', 'Sin grupo'],
                                ['id_metodo', 'Forma de pago', $metodos, 'id_metodo', 'nombre_metodo', 'Sin preferencia'],
                            ] as [$campo, $etiqueta, $opciones, $clave, $nombre, $sinSeleccion])
                                @php($seleccion = old($campo, $cliente?->{$campo}))
                                <div class="col-md-4">
                                    <label for="{{ $campo }}" class="form-label">{{ $etiqueta }}</label>
                                    <select class="form-select" id="{{ $campo }}" name="{{ $campo }}">
                                        <option value="">{{ $sinSeleccion }}</option>
                                        @if ($seleccion && !$opciones->contains($clave, $seleccion))
                                            <option value="{{ $seleccion }}" disabled selected>Selección anterior</option>
                                        @endif
                                        @foreach ($opciones as $opcion)
                                            <option value="{{ $opcion->{$clave} }}" @selected($seleccion == $opcion->{$clave})>{{ $opcion->{$nombre} }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                            <div class="col-md-6">
                                <label for="dias" class="form-label">Días de crédito</label>
                                <input type="number" min="0" class="form-control" id="dias" name="dias" value="{{ old('dias', $cliente?->dias) }}">
                            </div>
                            <div class="col-md-6">
                                <label for="riesgo_maximo" class="form-label">Límite de crédito</label>
                                <input type="number" min="0" step="0.01" class="form-control" id="riesgo_maximo" name="riesgo_maximo"
                                    value="{{ old('riesgo_maximo', $cliente?->riesgo_maximo) }}">
                            </div>
                        </div>

                        @if ($cliente)
                            @include('Clientes.ConfiguracionAdicional')
                        @endif
                    </div>
                </details>
            </section>
        </div>

        <div class="rocco-simple-form__footer">
            <a href="{{ route('clientes.index') }}" class="btn rocco-btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">{{ $cliente ? 'Guardar cambios' : 'Guardar cliente' }}</button>
        </div>
    </form>
</div>
@endsection
