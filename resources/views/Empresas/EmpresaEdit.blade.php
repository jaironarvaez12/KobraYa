@extends('layouts.master')

@section('titulo', 'Editar empresa')

@section('contenido')
<x-admin-form
    eyebrow="Organización"
    title="Editar empresa"
    description="El RIF y la razón social se administran aquí para todas sus sucursales."
    :back-url="route('empresas.index')"
    back-label="Volver a Organización"
    :action="route('empresas.update', $empresa)"
    method="PUT"
    section-title="Datos legales de la empresa"
    section-description="Los campos con asterisco son obligatorios."
    submit-label="Guardar cambios"
    wide
    enctype="multipart/form-data">
    @include('organizacion.empresas-campos', ['registro' => $empresa, 'editando' => true])
</x-admin-form>
@endsection
