@extends('layouts.master')

@section('titulo', 'Nueva unidad')

@section('contenido')
<x-admin-form eyebrow="Inventario" title="Nueva unidad"
    description="Define cómo se expresan las cantidades de tus productos."
    :back-url="route('unidades.index')" back-label="Volver a unidades"
    :action="route('unidades.store')" section-title="Datos de la unidad"
    section-description="Registra un nombre claro y una abreviatura fácil de reconocer."
    icon="solar:ruler-cross-pen-outline" submit-label="Guardar unidad">
    <div class="row">
        <div class="col-md-7">
            <label for="nombre_unidad" class="form-label">Nombre <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('nombre_unidad') is-invalid @enderror"
                   id="nombre_unidad" name="nombre_unidad" value="{{ old('nombre_unidad') }}"
                   placeholder="Ej. Unidad, kilogramo o caja" autofocus>
            @error('nombre_unidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-5">
            <label for="abreviatura_unidad" class="form-label">Abreviatura <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('abreviatura_unidad') is-invalid @enderror"
                   id="abreviatura_unidad" name="abreviatura_unidad" value="{{ old('abreviatura_unidad') }}"
                   placeholder="Ej. Und., kg o cj.">
            @error('abreviatura_unidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</x-admin-form>
@endsection
