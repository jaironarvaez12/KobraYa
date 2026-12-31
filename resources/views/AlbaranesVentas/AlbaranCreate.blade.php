@extends('layouts.master')

@section('titulo', 'Inicio')

<style>
.select2-container {
  width: 100% !important;
}

.select2-container .selection {
  width: 100% !important;
  display: block;
}

.select2-selection--single {
  width: 100% !important;
  height: 45px !important;      /* ✅ más alto */
  padding: 8px 12px !important; /* ✅ texto centrado verticalmente */
  line-height: 28px !important; /* ✅ ajusta alineación del texto */
}

.select2-selection__arrow {
  height: 45px !important; /* para que coincida con la altura */
}
</style>
@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
<div class="dashboard-main-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Añadir Pedidos</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{!! route('pedidos.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
        Pedidos
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Añadir Pedidos</li>
  </ul>
</div>
        
        <div class="card h-100 p-0 radius-12">
    <div class="card-body">
     

       

        <form method="POST" action="{{ route('comppedidos.store') }}">
            @csrf
            <div class="row">
                <!-- Nombre -->
                  <div class="col-md-4 mb-3">
                        <label for="depart" class="form-label fw-semibold text-primary-light text-sm mb-8">Pedido<span class="text-danger-600">*</span> </label>
                        <select class="form-control radius-8 form-select" id="id_pedido" name="id_pedido">
                            <option value="0">Seleccione un Pedido</option>
                            {{-- @foreach ($pedidos as $pedido)
                                <option value="{{ $pedido->id_pedido }}"
                                    @if ($pedido->id_pedido  == old('id_pedido')) 
                                        selected = "selected" @endif>{{$pedido->id_pedido}} - {{$pedido->id_pedido}}</option>
                            @endforeach --}}
                          
                        </select>
                    </div>
               
                </div>
             
            <div class="row">
                
                <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0" id="tabla_articulos">
                      <thead>
                        <tr>
                          <th scope="col">Producto</th>
                          <th scope="col" class="text-end">Costo</th>
                          <th scope="col">Unidad</th>
                          <th scope="col" >Cantidad</th>
                          <th scope="col" class="text-end">Total Parcial</th>
                      
                          <th scope="col" class="text-center">Accion</th>
                        </tr>
                      </thead>
                      <tbody>

                       
                       
                        
                      
                      </tbody>
                    </table>
                </div>
            </div>
            <input type="hidden" name="datos_articulos" id="datos_articulos">

            <!-- Botones -->
            <div class="d-flex align-items-center justify-content-center gap-3 mt-3">
                <button type="button"
                        onclick="window.location.href='{{ route('comppedidos.index') }}'"
                        class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-56 py-11 radius-8">
                    Cancelar
                </button>
                <button type="submit" class="btn btn-primary border border-primary-600 text-md px-56 py-12 radius-8" onClick="CapturarDatosTabla()">
                    Guardar
                </button>
            </div>
        </form>
    </div>
</div>

    </div>
@endsection


@section('scripts')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">

<!-- jQuery (debes tener solo UNA versión en toda la página) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- Select2 JS (DEBE ir después de jQuery) -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js"></script>
<script>
      var BuscarArticulos = "{{ url('buscararticulos') }}"; 
</script>
<script type="text/javascript" src="{{ asset('assets\js\CompPedido.js') }}"></script>


<script>
const BuscarArticulosBase = "{{ url('buscararticuloscompra') }}"; // sin parámetro

$('.js-articulos').select2({
  placeholder: 'Buscar artículo…',
  minimumInputLength: 1,
  width: '100%',
  ajax: {
    delay: 250, // opcional: evita demasiadas peticiones
    transport: function (params, success, failure) {
      const term = params.data?.term ?? '';
      if (!term) return;

      const url = `${BuscarArticulosBase}/${encodeURIComponent(term)}`;

      $.ajax({
        url,
        type: 'GET',
        dataType: 'json',
        success,
        error: failure
      });
    },
    processResults: function (resp) {
      return {
        results: (resp.articulos || []).map(it => ({
          id: it.id,
          text: it.nombre,              // lo que muestra select2
          precio: it.precio,
          unidad: it.unidad,
          precio_compra: it.precio_compra,
          descripcion: it.descripcion_articulo,
          imagen: it.imagen_articulo,
          id_unidad: it.id_unidad,
          id_categoria: it.id_categoria,
          estatus: it.estatus,
          activo: it.activo
        }))
      };
    }
  },
  language: {
    inputTooShort: () => 'Escribe al menos 1 carácter…',
    searching:     () => 'Buscando…',
    noResults:     () => 'Sin resultados'
  }
});
</script>
@endsection


    
  

  