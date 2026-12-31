@extends('layouts.master')

@section('titulo', 'Inicio')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Crear Factura</h6>
  <ul class="d-flex align-items-center gap-2">
    
    <li>-</li>
    <li class="fw-medium">Crear Factura</li>
  </ul>
</div>

        <div class="card h-100 p-0 radius-12">
            
            <div class="card-body p-24">
                
               
            @if($FacturaCreada!= null)
                <div class="alert alert-success background-success">
                    <strong>La factura ya fue generada. <a href="{{route('verfacturaventa', $FacturaCreada->id_factura )}}" target="_blank" rel="noopener" class="text-white">Ver factura #{{$FacturaCreada->id_factura}} ↗</a></strong>
                </div>
            @else
            
            @endif
             
            </div>
        </div>
    </div>

@endsection

@section('scripts')

@endsection

    
  
