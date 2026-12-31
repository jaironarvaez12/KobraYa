@extends('layouts.master')

@section('titulo', 'Editar unidad')

@section('contenido')
<x-admin-form eyebrow="Inventario" title="Editar unidad"
    description="Actualiza la abreviatura utilizada en productos y movimientos."
    :back-url="route('unidades.index')" back-label="Volver a unidades"
    :action="route('unidades.update', $unidad->id_unidad)" method="PUT"
    section-title="Datos de la unidad"
    section-description="El nombre se conserva para proteger la consistencia del historial."
    icon="solar:ruler-cross-pen-outline" submit-label="Guardar cambios">
    <div class="row">
        <div class="col-md-7">
            <label for="nombre_unidad" class="form-label">Nombre</label>
            <input type="text" class="form-control" id="nombre_unidad" name="nombre_unidad"
                   value="{{ old('nombre_unidad', $unidad->nombre_unidad ?? '') }}" readonly>
            <span class="rocco-field-help">Este dato no puede modificarse.</span>
        </div>
        <div class="col-md-5">
            <label for="abreviatura_unidad" class="form-label">Abreviatura <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('abreviatura_unidad') is-invalid @enderror"
                   id="abreviatura_unidad" name="abreviatura_unidad"
                   value="{{ old('abreviatura_unidad', $unidad->abreviatura_unidad ?? '') }}">
            @error('abreviatura_unidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</x-admin-form>
@endsection
