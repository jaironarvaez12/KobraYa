@extends('layouts.master')

@section('titulo', 'Nueva empresa')

@section('contenido')
<x-admin-form
    eyebrow="Organización"
    title="Nueva empresa"
    description="El RIF y la razón social se administran aquí para todas sus sucursales."
    :back-url="route('empresas.index')"
    back-label="Volver a Organización"
    :action="route('empresas.store')"
    method="POST"
    section-title="Datos legales de la empresa"
    section-description="Los campos con asterisco son obligatorios."
    submit-label="Crear empresa y sede"
    wide
    enctype="multipart/form-data">
    <div class="mb-24"><x-tipo-negocio /></div>
    @include('organizacion.empresas-campos', ['registro' => null, 'editando' => false])
    <div class="mt-4"><x-modalidad-compras /></div>
</x-admin-form>
@endsection
