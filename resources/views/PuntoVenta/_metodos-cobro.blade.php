@foreach($metodos as $metodo)
<tr data-metodo-id="{{ $metodo->id_metodo }}" data-igtf="{{ $metodo->aplica_igtf ? 1 : 0 }}" data-efectivo="{{ app(\App\Services\GestionBancos::class)->tipo($metodo) === 'EFECTIVO' ? 1 : 0 }}">
    <td id="id_metodo" hidden>{{ $metodo->id_metodo }}</td>
    <td id="nombre_metodo" class="mp-metodo">{{ $metodo->nombre_metodo }}</td>
    <td><input type="number" class="form-control mp-monto text-end" min="0" step="0.01" value="0" id="cantidad" aria-label="Monto con {{ $metodo->nombre_metodo }}"><small class="mp-igtf" hidden></small></td>
    <td><div class="rocco-payment-row-actions"><button type="button" class="btn btn-outline-primary btn-sm" data-completar-pago>Completar</button><button type="button" class="btn btn-light btn-sm" data-limpiar-pago aria-label="Limpiar {{ $metodo->nombre_metodo }}">×</button></div></td>
</tr>
@endforeach
