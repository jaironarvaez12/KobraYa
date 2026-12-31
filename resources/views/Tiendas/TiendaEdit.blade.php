@extends('layouts.master')

@section('titulo', 'Editar sucursal')

@section('contenido')
<x-admin-form
    eyebrow="Organización"
    title="Editar sucursal"
    description="Esta sede opera sus ventas, compras e inventario bajo la empresa indicada."
    :back-url="route('empresas.index')"
    back-label="Volver a Organización"
    :action="route('tiendas.update', $tienda)"
    method="PUT"
    section-title="Datos de la sucursal"
    section-description="Los campos con asterisco son obligatorios."
    submit-label="Guardar cambios"
    wide>
    @include('organizacion.tiendas-campos', ['registro' => $tienda, 'editando' => true])
</x-admin-form>
@endsection
