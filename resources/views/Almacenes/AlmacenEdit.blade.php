@extends('layouts.master')

@section('titulo', 'Editar almacén')

@section('contenido')
<x-admin-form
    eyebrow="Organización"
    title="Editar almacén"
    description="El almacén pertenece a la sucursal activa. Completa su ubicación si es distinta de la de la sucursal."
    :back-url="route('almacenes.index')"
    back-label="Volver a Almacenes"
    :action="route('almacenes.update', $almacen)"
    method="PUT"
    section-title="Datos del almacén"
    section-description="Los campos con asterisco son obligatorios."
    submit-label="Guardar cambios"
    wide
    enctype="multipart/form-data">
    @include('organizacion.almacenes-campos', ['registro' => $almacen, 'editando' => true])
</x-admin-form>
@endsection
