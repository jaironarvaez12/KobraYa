<!-- Modal Historial -->
<div class="modal fade" id="historialModal" tabindex="-1" aria-labelledby="historialModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      
      <div class="modal-header">
    <div class="d-flex flex-column">
        
        <h5 class="modal-title fw-semibold d-flex align-items-center gap-2" id="historialModalLabel">
            {{-- Si usas Bootstrap Icons puedes activar esto --}}
            {{-- <i class="bi bi-clock-history"></i> --}}
            Historial de la caja
            <br> Apertura: 
            @if($historialAbierto!=null)
            
                {{date('d-m-Y h:i A', strtotime( $historialAbierto->fecha_creacion)) }}

            
            @endif
        </h5>
        
    </div>

    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

      <div class="modal-body">
        {{-- Aquí va el contenido que quieras mostrar --}}
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="table-responsive mt-3">
                 <table class="table bordered-table sm-table mb-0" id="tabla_articulos">
                    <thead>
                    <tr>
                        <th>Id Venta</th>
                        <th>Cliente</th>
                        <th>Fecha</th>
                        <th>Monto</th>
                    </tr>
                    </thead>
                    <tbody>
                        @if($ventas!=null)
                            @foreach ($ventas as $venta)
                            <tr>
                                 <td>{{ $venta->id_venta }}</td>
                                <td>{{ $venta->nombre_cliente }}</td>
                                <td>{{ date('d-m-Y h:i A', strtotime( $venta->fecha_creacion)) }}</td>
                                <td>{{ $venta->total }}</td>
                            </tr>
                              
                            @endforeach
                        @endif
                    </tbody>
                </table>
                </div>
            </div>
                            {{-- Totales --}}
                               

                                
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>

    </div>
  </div>
</div>