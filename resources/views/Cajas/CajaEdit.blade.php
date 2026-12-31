@extends('layouts.master')

@section('titulo', 'Editar Caja')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Editar Caja </h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{!! route('cajas.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Cajas
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Editar Caja</li>
  </ul>
</div>
        
        <div class="card h-100 p-0 radius-12">
    <div class="card-body">
      

      

        <form method="POST" action=" {{ route('cajas.update', $caja->id_caja) }}">
            @csrf 
            @method('put')
            <div class="row">
                <!-- Nombre -->
                <div class="col-md-3 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Nombre Caja<span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="nombre_caja" name="nombre_caja" placeholder="Ingrese el nombre de la caja" value="{{ old('nombre_caja', $caja->nombre_caja ?? '') }}">
                </div>
               
                
                     
            </div>

            <!-- Botones -->
            <div class="d-flex align-items-center justify-content-center gap-3 mt-3">
               <button type="button"
                        onclick="window.location.href='{{ route('cajas.index') }}'"
                        class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-56 py-11 radius-8">
                    Cancelar
                </button>
                <button type="submit" class="btn btn-primary border border-primary-600 text-md px-56 py-12 radius-8">
                    Guardar
                </button>
            </div>
        </form>
    </div>
</div>

    </div>
@endsection


@section('scripts')

@endsection


    
  

  