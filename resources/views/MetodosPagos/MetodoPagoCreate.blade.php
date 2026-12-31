@extends('layouts.master')

@section('titulo', 'Nuevo método de pago')

@section('contenido')
<x-admin-form eyebrow="Configuración" title="Nuevo método de pago"
    description="Añade una forma de cobro disponible para las operaciones del negocio."
    :back-url="route('metodos_pagos.index')" back-label="Volver a métodos de pago"
    :action="route('metodos_pagos.store')" section-title="Identificación"
    section-description="Define cómo se mostrará este método tanto al equipo como al cliente de la tienda web."
    icon="solar:card-2-outline" submit-label="Guardar método">
    @include('MetodosPagos._campos')
</x-admin-form>
@endsection
