@extends('layouts.master')

@php
    $proveedor = $proveedor ?? null;
    $titulo = $proveedor ? 'Editar proveedor' : 'Nuevo proveedor';
    $tipos = ['Persona Fisica' => 'Persona natural', 'Empresa' => 'Empresa'];
    $documentos = [
        1 => 'CF', 2 => 'Cédula', 3 => 'CIF', 4 => 'CUIL', 5 => 'CUIT', 6 => 'DNI', 7 => 'DPI',
        8 => 'NIE', 9 => 'NIF', 10 => 'NIT', 11 => 'Pasaporte', 12 => 'RFC', 13 => 'RIF',
        14 => 'RNC', 15 => 'RTN', 16 => 'RUC', 17 => 'RUN', 18 => 'RUT', 19 => 'VAT',
    ];
@endphp

@section('titulo', $titulo)

@section('contenido')
<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjError')
    @include('mensajes.MsjValidacion')

    <x-operacion-encabezado area="Compras" :titulo="$titulo" descripcion="Los campos con asterisco son obligatorios.">
        <a href="{{ route('proveedores.index') }}" class="btn rocco-btn-secondary">Volver a proveedores</a>
    </x-operacion-encabezado>

    <form method="POST" action="{{ $proveedor ? route('proveedores.update', $proveedor) : route('proveedores.store') }}" class="rocco-simple-form">
        @csrf
        @if ($proveedor)
            @method('PUT')
        @endif
        <div class="rocco-simple-form__body">
            <section class="rocco-simple-form__section">
                <div class="rocco-simple-form__heading"><h2>Datos del proveedor</h2></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nombre_proveedor" class="form-label">Nombre o razón social @unless($proveedor)<span class="text-danger">*</span>@endunless</label>
                        <input type="text" class="form-control" id="nombre_proveedor" name="nombre_proveedor"
                            value="{{ old('nombre_proveedor', $proveedor?->nombre_proveedor) }}" maxlength="250" @if($proveedor) readonly @else required autofocus @endif>
                    </div>
                    <div class="col-md-6">
                        <label for="tipo" class="form-label">Tipo de proveedor @unless($proveedor)<span class="text-danger">*</span>@endunless</label>
                        @if ($proveedor)
                            <input type="text" class="form-control" id="tipo" value="{{ $tipos[$proveedor->tipo] ?? $proveedor->tipo }}" readonly>
                        @else
                            <select class="form-select" id="tipo" name="tipo" required>
                                @foreach ($tipos as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label for="id_documento" class="form-label">Documento @unless($proveedor)<span class="text-danger">*</span>@endunless</label>
                        @if ($proveedor)
                            <input type="text" class="form-control" id="id_documento" value="{{ $documentos[$proveedor->id_documento] ?? $proveedor->id_documento }}" readonly>
                        @else
                            <select class="form-select" id="id_documento" name="id_documento" required>
                                @foreach ([13, 2, 11] as $codigo)
                                    <option value="{{ $codigo }}" @selected(old('id_documento', 13) == $codigo)>{{ $documentos[$codigo] }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="col-md-8">
                        <label for="dni" class="form-label">Número de documento @unless($proveedor)<span class="text-danger">*</span>@endunless</label>
                        <input type="text" class="form-control" id="dni" name="dni"
                            value="{{ old('dni', $proveedor?->dni) }}" maxlength="250" @if($proveedor) readonly @else required @endif>
                    </div>
                    <div class="col-12">
                        <label for="direccion" class="form-label">Dirección fiscal <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="direccion" name="direccion"
                            value="{{ old('direccion', $proveedor?->direccion) }}" maxlength="250" required>
                    </div>
                    <div class="col-md-6">
                        <label for="correo" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="correo" name="correo"
                            value="{{ old('correo', $proveedor?->correo) }}" maxlength="250">
                    </div>
                    <div class="col-md-6">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="tel" class="form-control" id="telefono" name="telefono"
                            value="{{ old('telefono', $proveedor?->telefono) }}" maxlength="250">
                    </div>
                </div>
            </section>

            <section class="rocco-simple-form__section">
                <details class="rocco-advanced" @if($errors->hasAny(['pais', 'ciudad', 'telefono2', 'id_metodo', 'id_serie', 'regimen', 'retencion'])) open @endif>
                    <summary><span><iconify-icon icon="solar:tuning-2-outline" aria-hidden="true"></iconify-icon> Opciones avanzadas</span></summary>
                    <div class="rocco-advanced__body">
                        <div class="row g-3">
                            @foreach (['pais' => 'País', 'ciudad' => 'Ciudad', 'telefono2' => 'Teléfono alternativo'] as $campo => $etiqueta)
                                <div class="col-md-4">
                                    <label for="{{ $campo }}" class="form-label">{{ $etiqueta }}</label>
                                    <input type="{{ $campo === 'telefono2' ? 'tel' : 'text' }}" class="form-control"
                                        id="{{ $campo }}" name="{{ $campo }}" maxlength="250" value="{{ old($campo, $proveedor?->{$campo}) }}">
                                </div>
                            @endforeach
                            <div class="col-md-6">
                                @php($metodoActual = old('id_metodo', $proveedor?->id_metodo))
                                <label for="id_metodo" class="form-label">Forma de pago preferida</label>
                                <select class="form-select" id="id_metodo" name="id_metodo">
                                    <option value="">Sin preferencia</option>
                                    @if ($metodoActual && !$metodos->contains('id_metodo', $metodoActual))
                                        <option value="{{ $metodoActual }}" disabled selected>Selección anterior</option>
                                    @endif
                                    @foreach ($metodos as $metodo)
                                        <option value="{{ $metodo->id_metodo }}" @selected($metodo->id_metodo == $metodoActual)>{{ $metodo->nombre_metodo }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if ($proveedor)
                                @foreach (['id_serie' => 'Serie', 'regimen' => 'Régimen fiscal', 'retencion' => 'Retención'] as $campo => $etiqueta)
                                    <div class="col-md-6">
                                        <label for="{{ $campo }}" class="form-label">{{ $etiqueta }}</label>
                                        <input type="text" class="form-control" id="{{ $campo }}" name="{{ $campo }}"
                                            value="{{ old($campo, $proveedor->{$campo}) }}" maxlength="250">
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </details>
            </section>
        </div>

        <div class="rocco-simple-form__footer">
            <a href="{{ route('proveedores.index') }}" class="btn rocco-btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">{{ $proveedor ? 'Guardar cambios' : 'Guardar proveedor' }}</button>
        </div>
    </form>
</div>
@endsection
