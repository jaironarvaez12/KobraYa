@extends('layouts.master')

@section('titulo', 'Crear facturas en lote')

@section('contenido')
@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')
<div class="dashboard-main-body">
    <h6 class="fw-semibold mb-3">Crear facturas en lote Albaranes</h6>

    <form action="{{ route('facturasalbaranventacrearlote') }}" method="POST">
        @csrf

        <div class="card">
            <div class="card-body">
                <p class="mb-3">Se van a facturar los siguientes pedidos:</p>


                 <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0" id="tabla_articulos" >
                      <thead>
                        <tr>
                          
                          <th scope="col">Id Pedido</th>
                          <th scope="col">Fecha</th>
                          <th scope="col">Nombre Cliente</th>
                          <th scope="col">Producto</th>
                          <th scope="col">Precio </th>
                          <th scope="col">Cantidad</th>
                          <th scope="col">Total</th>
                        </tr>
                      </thead>
                      <tbody>


                       @foreach ($articulos as $articulo)
                            <tr>
                                <td id="id_pedido" ><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->id_venta }}</span></td>
                                <td id="id_albaran" style="display: none"><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->id_albaran_venta }}</span></td>
                                <td id="fecha_creacion"><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->fecha_creacion }}</span></td>
                                <td id="nombre_proveedor"><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->nombre_cliente }}</span></td>
                                <td id="id_articulo" style="display: none"><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->id_articulo }}</span></td>
                                <td id="nombre_articulo"><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->nombre_articulo }}</span></td>
                                <td id="precio"><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->precio }}</span></td>
                                <td id="cantidad"><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->cantidad }}</span></td>
                                <td id="total"><span class="text-md mb-0 fw-normal text-secondary-light">{{ $articulo->total }}</span></td>
                              
                                
                            </tr>
                        @endforeach 
                        
                      
                      </tbody>
                    </table>
                </div>
                  {{-- === Detalles de pago + Resumen lateral === --}}
                <div class="row g-16 justify-content-end">
                    
                   

                    {{-- Resumen de totales (lateral derecho) --}}
                    <div class="col-12 col-lg-4">
                        <div class="bg-base radius-12 p-16 h-100">
                        <div class="mb-8 fw-semibold"></div>
                        <div class="d-flex justify-content-between align-items-center mb-12">
                            <span class="text-secondary-light">Impuesto</span>
                            <span class="fw-medium"> {{ $totales->impuesto }}€</span>
                        </div>

                        
                        <div class="d-flex justify-content-between align-items-center mb-12">
                            <span class="text-secondary-light">Descuento</span>
                            <span class="fw-medium">{{ $totales->descuento }}€ </span>
                        </div>

                        
                        <div class="d-flex justify-content-between align-items-center mb-16">
                            <span class="text-secondary-light">Envío</span>
                            <span class="fw-medium"> {{ $totales->envio }}€ </span>
                        </div>

                        <div class="border-top pt-12 d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">Total</span>
                            <span class="fw-bold text-danger-600">{{ $totales->total }}€ </span>
                        </div>
                        </div>
                    </div>
                </div>
               
                <input type="hidden" name="datos_articulos" id="datos_articulos" >
                <input type="hidden" name="datos_pedidos" id="datos_pedidos" value="{{ json_encode($ventasSinFactura) }}">
                <input type="hidden" name="datos_albaranes" id="datos_albaranes" value="{{ json_encode($albaranes) }}">
                <input type="hidden" name="impuesto" id="impuesto" value="{{  $totales->impuesto }}">
                <input type="hidden" name="descuento" id="descuento" value="{{ $totales->descuento }}">
                <input type="hidden" name="envio" id="envio" value="{{$totales->envio }}">
                <input type="hidden" name="total" id="total" value="{{ $totales->total }}">

                {{-- Aquí puedes agregar más campos generales de la factura si aplica --}}
                {{-- Ejemplo:
                <div class="mb-3">
                    <label class="form-label">Fecha de facturación</label>
                    <input type="date" name="fecha" class="form-control">
                </div>
                --}}
                <div class="d-flex align-items-center justify-content-center gap-3 mt-3">
                    <button type="submit" class="btn btn-primary" onClick="CapturarDatosTabla()">
                        Generar factura
                    </button>
                    <a href="{{ route('pedidos.index') }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                    </div>
            </div>
        </div>
    </form>
</div>
@endsection
@section('scripts')
<script>
    //OBTENER DATOS DE LA TABLA 
function CapturarDatosTabla()
{
    let lista_articulos = [];
    
    document.querySelectorAll('#tabla_articulos tbody tr').forEach(function(e){
        let fila = {
            
            id_pedido: e.querySelector('#id_pedido').innerText,
            fecha_creacion: e.querySelector('#fecha_creacion').innerText,
            id_albaran: e.querySelector('#id_albaran').innerText,
            id_articulo: e.querySelector('#id_articulo').innerText,
            precio: e.querySelector('#precio').innerText,
            cantidad: e.querySelector('#cantidad').innerText,
            total: e.querySelector('#total').innerText,
           
       
           
        };

       lista_articulos.push(fila);
    });

    
    $('#datos_articulos').val(JSON.stringify(lista_articulos)); //PASA DATOS DE LA TABLA A CAMPO OCULTO APRA ENVIAR POR POST
     console.log(lista_articulos);

   
    return lista_articulos;

}



</script>
@endsection