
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
            <div class="tm_invoice_left">
            <div class="tm_logo"> <img src="{{ \App\Support\MarcaTienda::urlDocumento($pedido->imagen) }}" alt="Logo"></div>
         
            </div>
            <div class="tm_invoice_right tm_text_right">
              <div class="tm_primary_color tm_f50 tm_text_uppercase">{{$pedido->nombre_tienda}}</div>
            </div>
          </div>
          <div class="tm_invoice_info tm_mb20">
            <div class="tm_invoice_seperator tm_gray_bg"></div>
            <div class="tm_invoice_info_list">
              <p class="tm_invoice_number tm_m0">Numero de factura: <b class="tm_primary_color">{{$pedido->codigo_compra}}</b></p>
              <p class="tm_invoice_date tm_m0">Fecha: <b class="tm_primary_color">{{ date('d-m-Y g:i:s A', strtotime($pedido->fecha)) }}</b></p>
              <p class="tm_invoice_date tm_m0">Estatus pedido: <b class="tm_primary_color"></b></p>
            </div>
          </div>
          <div class="tm_invoice_head tm_mb10">
            <div class="tm_invoice_left">
              <p class="tm_mb2"><b class="tm_primary_color">Proveedor:</b></p>
              <p>
             {{$pedido->nombre_proveedor}} <br>
               {{$pedido->direccion}} <br>{{$pedido->telefono}}<br>
              {{$pedido->correo}}
              </p>
            </div>
            <div class="tm_invoice_right tm_text_right">
              <p class="tm_mb2"><b class="tm_primary_color">Tienda:</b></p>
              <p>
                {{ $pedido->razon_social ?? $pedido->nombre_tienda }} · RIF: {{ $pedido->rif ?? 'No registrado' }} <br>
                {{$pedido->direccion_tienda}}<br>
                {{$pedido->telefono_tienda}}<br>
                {{$pedido->correo_tienda}}
              </p>
            </div>
          </div>
          <div class="tm_table tm_style1 tm_mb30">
            <div class="tm_round_border">
              <div class="tm_table_responsive">
                <table>
                  <thead>
                    <tr>
                      <th class="tm_width_3 tm_semi_bold tm_primary_color tm_gray_bg">Producto</th>
                      <th class="tm_width_3 tm_semi_bold tm_primary_color tm_gray_bg">Costo Unitario</th>
                      <th class="tm_width_4 tm_semi_bold tm_primary_color tm_gray_bg">Unidad</th>
                      <th class="tm_width_2 tm_semi_bold tm_primary_color tm_gray_bg">Cantidad</th>
                              <th class="tm_width_2 tm_semi_bold tm_primary_color tm_gray_bg tm_text_right">Total</th>
            
                    </tr>
                  </thead>
                  <tbody>
                       @foreach ($articulos as $articulo)
                        <tr>
                            <td class="tm_width_3">{{ $articulo->nombre_articulo }}</td>
                            <td class="tm_width_4">{{ $articulo->precio }} {{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }}</td>
                            <td class="tm_width_2">{{ $articulo->nombre_unidad }}</td>
                            <td class="tm_width_1">{{ $articulo->cantidad }} </td>
                            <td class="tm_width_2 tm_text_right">{{ $articulo->total }} {{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }}</td>
                        </tr>
                        @endforeach
                   
                  </tbody>
                </table>
              </div>
            </div>
            <div class="tm_invoice_footer">
              <div class="tm_left_footer">
                <p class="tm_mb2"><b class="tm_primary_color">Metodo de Pago:</b></p>
                <p class="tm_m0">fefe<br>Total: {{$pedido->total}} {{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }}</p>
              </div>
              <div class="tm_right_footer">
                <table>
                  <tbody>
                   
                    <tr>
                      <td class="tm_width_3 tm_primary_color tm_border_none ">Impuesto <span class="tm_ternary_color">(21%)</span></td>
                      <td class="tm_width_3 tm_primary_color tm_text_right tm_border_none ">{{$pedido->impuesto}} {{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }}</td>
                    </tr>
                    <tr>
                      <td class="tm_width_3 tm_primary_color tm_border_none tm_pt0">Descuento </td>
                      <td class="tm_width_3 tm_primary_color tm_text_right tm_border_none tm_pt0">{{$pedido->descuento}} {{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }}</td>
                    </tr>
                    <tr>
                      <td class="tm_width_3 tm_primary_color tm_border_none tm_pt0">Envio </td>
                      <td class="tm_width_3 tm_primary_color tm_text_right tm_border_none tm_pt0">{{$pedido->envio}} {{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }}</td>
                    </tr>
                    <tr class="tm_border_top tm_border_bottom">
                      <td class="tm_width_3 tm_border_top_0 tm_bold tm_f16 tm_primary_color">Total	</td>
                      <td class="tm_width_3 tm_border_top_0 tm_bold tm_f16 tm_primary_color tm_text_right">{{$pedido->total}} {{ $pedido->moneda_operacion ?? config('roccocode.currency_symbol') }}</td>
                    </tr>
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
