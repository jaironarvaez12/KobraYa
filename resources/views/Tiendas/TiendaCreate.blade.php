@extends('layouts.master')

@section('titulo', 'Nueva sucursal')

@section('contenido')
<x-admin-form
    eyebrow="Organización"
    title="Nueva sucursal"
    description="Esta sede opera sus ventas, compras e inventario bajo la empresa indicada."
    :back-url="route('empresas.index')"
    back-label="Volver a Organización"
    :action="route('tiendas.store')"
    method="POST"
    section-title="Datos de la sucursal"
    section-description="Los campos con asterisco son obligatorios."
    submit-label="Crear sucursal"
    wide>
    @include('organizacion.tiendas-campos', ['registro' => $empresa, 'editando' => false])
</x-admin-form>
@endsection
