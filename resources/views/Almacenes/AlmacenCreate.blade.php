@extends('layouts.master')

@section('titulo', 'Nuevo almacén')

@section('contenido')
<x-admin-form
    eyebrow="Organización"
    title="Nuevo almacén"
    description="El almacén pertenece a la sucursal activa. Completa su ubicación si es distinta de la de la sucursal."
    :back-url="route('almacenes.index')"
    back-label="Volver a Almacenes"
    :action="route('almacenes.store')"
    method="POST"
    section-title="Datos del almacén"
    section-description="Los campos con asterisco son obligatorios."
    submit-label="Crear almacén"
    wide
    enctype="multipart/form-data">
    @include('organizacion.almacenes-campos', ['registro' => null, 'editando' => false])
</x-admin-form>
@endsection
