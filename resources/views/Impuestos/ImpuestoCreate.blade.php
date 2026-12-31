@extends('layouts.master')

@section('titulo', 'Nuevo impuesto')

@section('contenido')
<x-admin-form eyebrow="Configuración fiscal" title="Nuevo impuesto"
    description="Configura una tasa que podrás aplicar a productos y operaciones."
    :back-url="route('impuestos.index')" back-label="Volver a impuestos"
    :action="route('impuestos.store')" section-title="Datos del impuesto"
    section-description="Identifica la tasa con un nombre claro y su porcentaje."
    icon="solar:percent-circle-outline" submit-label="Guardar impuesto">
    <div class="row">
        <div class="col-md-7">
            <label for="nombre_impuesto" class="form-label">Nombre <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('nombre_impuesto') is-invalid @enderror"
                   id="nombre_impuesto" name="nombre_impuesto" value="{{ old('nombre_impuesto') }}"
                   placeholder="Ej. IVA general" autofocus>
            @error('nombre_impuesto')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-5">
            <label for="porcentaje" class="form-label">Porcentaje <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="number" class="form-control @error('porcentaje') is-invalid @enderror"
                       id="porcentaje" name="porcentaje" value="{{ old('porcentaje') }}" placeholder="16">
                <span class="input-group-text">%</span>
            </div>
            @error('porcentaje')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    </div>
</x-admin-form>
@endsection
