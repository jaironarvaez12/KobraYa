@extends('layouts.master')

@section('titulo', 'Nueva tarifa')

@section('contenido')
<x-admin-form eyebrow="Configuración comercial" title="Nueva tarifa"
    description="Define una regla de precio reutilizable para tus productos."
    :back-url="route('tarifas.index')" back-label="Volver a tarifas"
    :action="route('tarifas.store')" section-title="Regla de cálculo"
    section-description="Indica el margen y cómo debe ajustarse el resultado del precio."
    icon="solar:tag-price-outline" submit-label="Guardar tarifa">
    <div class="row">
        <div class="col-12">
            <label for="nombre_tarifa" class="form-label">Nombre de la tarifa <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('nombre_tarifa') is-invalid @enderror"
                   id="nombre_tarifa" name="nombre_tarifa" value="{{ old('nombre_tarifa') }}"
                   placeholder="Ej. Público, mayorista o distribuidor" autofocus>
            @error('nombre_tarifa')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="margen" class="form-label">Margen <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="number" class="form-control @error('margen') is-invalid @enderror"
                       id="margen" name="margen" value="{{ old('margen') }}">
                <span class="input-group-text">%</span>
            </div>
            @error('margen')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="redondeo" class="form-label">Redondeo <span class="text-danger">*</span></label>
            <input type="number" class="form-control @error('redondeo') is-invalid @enderror"
                   id="redondeo" name="redondeo" value="{{ old('redondeo') }}">
            @error('redondeo')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="ajustar" class="form-label">Dirección del ajuste <span class="text-danger">*</span></label>
            <select class="form-select @error('ajustar') is-invalid @enderror" id="ajustar" name="ajustar">
                <option value="ARRIBA" @selected(old('ajustar') === 'ARRIBA')>Hacia arriba</option>
                <option value="ABAJO" @selected(old('ajustar') === 'ABAJO')>Hacia abajo</option>
            </select>
            @error('ajustar')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="menos" class="form-label">Valor a restar <span class="text-danger">*</span></label>
            <input type="number" class="form-control @error('menos') is-invalid @enderror"
                   id="menos" name="menos" value="{{ old('menos') }}">
            @error('menos')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</x-admin-form>
@endsection
