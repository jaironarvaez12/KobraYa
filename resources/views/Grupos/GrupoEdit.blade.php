@extends('layouts.master')

@section('titulo', 'Editar Tarifas')


@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Editar Grupos</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{!! route('grupos.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Grupos
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Editar Grupos</li>
  </ul>
</div>
        
        <div class="card h-100 p-0 radius-12">
    <div class="card-body">
      

      

        <form method="POST" action=" {{ route('grupos.update', $grupo->id_grupo_cliente) }}">
            @csrf 
            @method('put')
            <div class="row">
                <!-- Nombre -->
                <div class="col-md-3 mb-3">
                    <label for="name" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Nombre Grupo<span class="text-danger-600">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" id="nombre_grupo" name="nombre_grupo" placeholder="Ingrese el nombre del grupo" value="{{ old('nombre_grupo', $grupo->nombre_grupo ?? '') }}">
                </div>
               
                
                     
            </div>

            <!-- Botones -->
            <div class="d-flex align-items-center justify-content-center gap-3 mt-3">
               <button type="button"
                        onclick="window.location.href='{{ route('grupos.index') }}'"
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


    
  

  