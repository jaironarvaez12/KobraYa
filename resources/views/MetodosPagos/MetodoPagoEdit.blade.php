@extends('layouts.master')

@section('titulo', 'Editar método de pago')

@section('contenido')
<x-admin-form eyebrow="Configuración" title="Editar método de pago"
    description="Actualiza su nombre, los datos que verá el cliente y la validación del comprobante."
    :back-url="route('metodos_pagos.index')" back-label="Volver a métodos de pago"
    :action="route('metodos_pagos.update', $metodo->id_metodo)" method="PUT"
    section-title="Configuración del cobro" section-description="Los pedidos existentes conservan la información con la que fueron creados."
    icon="solar:card-2-outline" submit-label="Guardar cambios">
    @include('MetodosPagos._campos', ['metodo' => $metodo])
</x-admin-form>
@endsection
