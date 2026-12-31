
<!DOCTYPE html>
<html class="no-js" lang="en">

<head>
  <!-- Meta Tags -->
  <meta charset="utf-8">
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="author" content="Laralink">
  <!-- Site Title -->
  <title>Factura Compra</title>
<link rel="stylesheet" href="{{ asset('assets/factura/css/style.css') }}">
</head>

<style>
    .tm_invoice.tm_style1 .tm_logo img {
    max-height: 120px;
}
</style>
<body>
  <div class="tm_container">
    <div class="tm_invoice_wrap">
      <div class="tm_invoice tm_style1" id="tm_download_section">
        <div class="tm_invoice_in">

          <div class="tm_invoice_head tm_align_center tm_mb20">
              <div class="tm_primary_color tm_f30 tm_text_uppercase">Historial de movimientos {{ $articuloProducto->nombre_articulo }}</div>
          
          </div>
          <div class="tm_invoice_info tm_mb20">
          
            <div class="tm_invoice_info_list">
              {{-- <p class="tm_invoice_number tm_m0">Numero de factura: <b class="tm_primary_color">{{$pedido->codigo_compra}}</b></p>
              <p class="tm_invoice_date tm_m0">Fecha: <b class="tm_primary_color">{{ date('d-m-Y g:i:s A', strtotime($pedido->fecha)) }}</b></p>
              <p class="tm_invoice_date tm_m0">Estatus pedido: <b class="tm_primary_color"></b></p> --}}
            </div>
          </div>
          <div class="tm_invoice_head tm_mb10">
            <div class="tm_invoice_left">
              <p class="tm_mb2"><b class="tm_primary_color">Articulo:</b></p>
              <p>
             {{-- {{$pedido->nombre_proveedor}} <br>
               {{$pedido->direccion}} <br>{{$pedido->telefono}}<br>
              {{$pedido->correo}} --}}
              </p>
            </div>
            {{-- <div class="tm_invoice_right tm_text_right">
              <p class="tm_mb2"><b class="tm_primary_color">Tienda:</b></p>
              <p>
                {{$pedido->nombre_tienda}} <br>
                {{$pedido->direccion_tienda}}<br>
                {{$pedido->telefono_tienda}}<br>
                {{$pedido->correo_tienda}} 
              </p>
            </div> --}}
          </div>
          <div class="tm_table tm_style1 tm_mb30">
            <div class="tm_round_border">
              <div class="tm_table_responsive">
                <table>
                  <thead>
                    <tr>
                      <th class="tm_width_3 tm_semi_bold tm_primary_color tm_gray_bg">Origen</th>
                      <th class="tm_width_3 tm_semi_bold tm_primary_color tm_gray_bg">Fecha</th>
                      <th class="tm_width_3 tm_semi_bold tm_primary_color tm_gray_bg">Stock de Entrada</th>
                      <th class="tm_width_3 tm_semi_bold tm_primary_color tm_gray_bg">Stock de Salida</th>
                
            
                    </tr>
                  </thead>
                  <tbody>
                      @foreach ($articulos as $articulo)
                        <tr>
                            <td class="tm_width_3">  
                                @if($articulo->tipo=='ART')
                                    CARGA DE STOCK
                                @elseif($articulo->tipo=='VENT')
                                    VENTA
                                @elseif($articulo->tipo=='COMP')
                                    COMPRA
                                @elseif($articulo->tipo=='FACT')
                                    FACTURA
                              
                                @endif</td>
                            <td class="tm_width_3">{{ date('d-m-Y h:i A', strtotime($articulo->fecha)) }}</td>
                            <td class="tm_width_3">{{$articulo->entrada}}</td>
                            <td class="tm_width_3">{{$articulo->salida}}</td>
                     
                        </tr>
                        @endforeach
          
                  </tbody>
                </table>
              </div>
            </div>
          
          </div>
       
        </div>
      </div>
      <div class="tm_invoice_btns tm_hide_print">
        <button type="button" id="printBtn" class="tm_invoice_btn tm_color1">
            <span class="tm_btn_icon">
                <svg xmlns="http://www.w3.org/2000/svg" class="ionicon" viewBox="0 0 512 512">
                <path d="M384 368h24a40.12 40.12 0 0040-40V168a40.12 40.12 0 00-40-40H104a40.12 40.12 0 00-40 40v160a40.12 40.12 0 0040 40h24" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="32"/>
                <rect x="128" y="240" width="256" height="208" rx="24.32" ry="24.32" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="32"/>
                <path d="M384 128v-24a40.12 40.12 0 00-40-40H168a40.12 40.12 0 00-40 40v24" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="32"/>
                <circle cx="392" cy="184" r="24" fill="currentColor"/>
                </svg>
            </span>
            <span class="tm_btn_text">Print</span>
        </button>

        
        <button id="tm_download_btn" class="tm_invoice_btn tm_color2">
          <span class="tm_btn_icon">
            <svg xmlns="http://www.w3.org/2000/svg" class="ionicon" viewBox="0 0 512 512"><path d="M320 336h76c55 0 100-21.21 100-75.6s-53-73.47-96-75.6C391.11 99.74 329 48 256 48c-69 0-113.44 45.79-128 91.2-60 5.7-112 35.88-112 98.4S70 336 136 336h56M192 400.1l64 63.9 64-63.9M256 224v224.03" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="32"/></svg>
          </span>
          <span class="tm_btn_text">Download</span>
        </button>
      </div>
    </div>
  </div>
<script src="{{ asset('assets/factura/js/jquery.min.js') }}"></script>
<script src="{{ asset('assets/factura/js/jspdf.min.js') }}"></script>
<script src="{{ asset('assets/factura/js/html2canvas.min.js') }}"></script>
<script src="{{ asset('assets/factura/js/main.js') }}"></script>



</body>
</html>
