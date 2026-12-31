
<!DOCTYPE html>
<html class="no-js" lang="en">

<head>
  <!-- Meta Tags -->
  <meta charset="utf-8">
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="author" content="Laralink">
  <!-- Site Title -->
  <title>Historial de Movimientos Cliente</title>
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

         
         <div class="tm_primary_color tm_f50 tm_text_uppercase">{{$cliente->nombre_cliente}}</div>
         
            </div>
            <div class="tm_invoice_right tm_text_right">
              
            </div>
          </div>
          <div class="tm_invoice_info tm_mb20">
      
            <div class="tm_invoice_info_list">
               <p class="tm_invoice_number tm_m0">Direccion <b class="tm_primary_color">{{$cliente->direccion}}</b></p>
           
               <p class="tm_invoice_number tm_m0">Numero de Telefono: <b class="tm_primary_color">{{$cliente->telefono}}</b></p>
               <p class="tm_invoice_number tm_m0">Correo: <b class="tm_primary_color">{{$cliente->correo}}</b></p>
 
            </div>
          </div>
          
          <div class="tm_table tm_style1 tm_mb30">
            <div class="tm_round_border">
              <div class="tm_table_responsive">
                <table>
                  <thead>
                    <tr>
                      <th class="tm_width_2 tm_semi_bold tm_primary_color tm_gray_bg">Tipo</th>
                      <th class="tm_width_3 tm_semi_bold tm_primary_color tm_gray_bg">Codigo</th>
                      <th class="tm_width_2 tm_semi_bold tm_primary_color tm_gray_bg">Total</th>
                      <th class="tm_width_2 tm_semi_bold tm_primary_color tm_gray_bg">Fecha</th>
                      <th class="tm_width_2 tm_semi_bold tm_primary_color tm_gray_bg tm_text_right">Estatus</th>
            
                    </tr>
                  </thead>
                  <tbody>
                     @php
                            // $sumaTotales = $articulos->sum('total');;
                        @endphp
                        @if($historial != null && count($historial) > 0)
                                        @foreach($historial as $item)
                                            <tr>
                                                {{-- <td id="id_movimiento">{{ $item->id_movimiento }}</td> --}}
                                                <td id="tipo">
                                                    @if($item->tipo == 'VENTA')
                                                        VENTA
                                                    @elseif($item->tipo == 'PRESUPUESTO')
                                                        PRESUPUESTO
                                                    @elseif($item->tipo == 'FACTURA')
                                                        FACTURA
                                                    @else
                                                        {{ $item->tipo }}
                                                    @endif
                                                </td>
                                                <td id="codigo">{{ $item->codigo }}</td>
                                                <td id="total">{{ $item->total }}</td>
                                                <td id="fecha">
                                                    {{ date('d-m-Y h:i A', strtotime( $item->fecha)) }}
                                                </td>
                                                <td id="estatus">{{ $item->estatus }}</td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="5" class="text-center">No hay movimientos para este cliente.</td>
                                        </tr>
                                    @endif
                   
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

        
        {{-- <button id="tm_download_btn" class="tm_invoice_btn tm_color2">
          <span class="tm_btn_icon">
            <svg xmlns="http://www.w3.org/2000/svg" class="ionicon" viewBox="0 0 512 512"><path d="M320 336h76c55 0 100-21.21 100-75.6s-53-73.47-96-75.6C391.11 99.74 329 48 256 48c-69 0-113.44 45.79-128 91.2-60 5.7-112 35.88-112 98.4S70 336 136 336h56M192 400.1l64 63.9 64-63.9M256 224v224.03" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="32"/></svg>
          </span>
          <span class="tm_btn_text">Download</span>
        </button> --}}
      </div>
    </div>
  </div>
<script src="{{ asset('assets/factura/js/jquery.min.js') }}"></script>
<script src="{{ asset('assets/factura/js/jspdf.min.js') }}"></script>
<script src="{{ asset('assets/factura/js/html2canvas.min.js') }}"></script>
<script src="{{ asset('assets/factura/js/main.js') }}"></script>



<script>
    $('#tm_download_btn').on('click', function () {
        var downloadSection = $('#tm_download_section');

        if (!downloadSection.length) {
            console.error('No se encontró #tm_download_section');
            alert('Error: no se encontró la sección a exportar.');
            return;
        }

        // Detectar jsPDF según la versión
        var JsPDFClass = (window.jspdf && window.jspdf.jsPDF) ? window.jspdf.jsPDF : window.jsPDF;
        if (!JsPDFClass) {
            console.error('jsPDF no está disponible');
            alert('Error: jsPDF no está cargado correctamente.');
            return;
        }

        var cWidth  = downloadSection.width();
        var cHeight = downloadSection.height();

        // Opcional: pequeño margen
        var topLeftMargin = 20;

        // Tamaño del PDF (A4 vertical) en puntos
        var pdf = new JsPDFClass('p', 'pt', 'a4');
        var pdfWidth  = pdf.internal.pageSize.getWidth();
        var pdfHeight = pdf.internal.pageSize.getHeight();

        // Ajustar la imagen al ancho del PDF
        var canvasImageWidth  = pdfWidth - topLeftMargin * 2;
        var canvasImageHeight = (cHeight * canvasImageWidth) / cWidth;

        // Total de páginas necesarias
        var totalPDFPages = Math.ceil(canvasImageHeight / pdfHeight) - 1;

        html2canvas(downloadSection[0], {
            scale: 2,
            useCORS: true,
            scrollX: 0,
            scrollY: -window.scrollY,
            windowWidth: document.documentElement.scrollWidth,
            windowHeight: document.documentElement.scrollHeight
        }).then(function (canvas) {
            var imgData = canvas.toDataURL('image/png', 1.0);

            // Recalcular alturas con el canvas ya generado
            canvasImageHeight = (canvas.height * canvasImageWidth) / canvas.width;
            totalPDFPages = Math.ceil(canvasImageHeight / pdfHeight) - 1;

            // Primera página
            pdf.addImage(
                imgData,
                'PNG',
                topLeftMargin,
                topLeftMargin,
                canvasImageWidth,
                canvasImageHeight
            );

            // Páginas siguientes
            for (var i = 1; i <= totalPDFPages; i++) {
                pdf.addPage();
                pdf.addImage(
                    imgData,
                    'PNG',
                    topLeftMargin,
                    -(pdfHeight * i) + topLeftMargin,
                    canvasImageWidth,
                    canvasImageHeight
                );
            }

            pdf.save('historial_cliente.pdf');
        }).catch(function (err) {
            console.error('Error al generar el PDF:', err);
            alert('Ocurrió un error al generar el PDF. Revisa la consola.');
        });
    });
</script>

</body>
</html>