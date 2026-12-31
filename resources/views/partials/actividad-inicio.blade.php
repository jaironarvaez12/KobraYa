@if ($filas->isEmpty())
    <div class="rocco-home-empty">
        <span><iconify-icon icon="{{ $esVenta ? 'solar:cart-large-minimalistic-outline' : 'solar:bag-check-outline' }}" aria-hidden="true"></iconify-icon></span>
        <strong>{{ $esVenta ? 'Aún no hay ventas' : 'Aún no hay compras' }}</strong>
        <p>Las operaciones registradas aparecerán aquí.</p>
    </div>
@else
    <div class="table-responsive">
        <table class="table rocco-home-table">
            <thead><tr><th scope="col">{{ $esVenta ? 'Venta' : 'Compra' }}</th><th scope="col">Fecha</th><th scope="col">{{ $esVenta ? 'Cliente' : 'Proveedor' }}</th><th scope="col" class="text-end">Total</th></tr></thead>
            <tbody>
                @foreach ($filas as $fila)
                    <tr>
                        <td><span class="rocco-code-pill">#{{ $esVenta ? $fila->id_venta : $fila->id_pedido }}</span></td>
                        <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($esVenta ? $fila->fecha_creacion : $fila->fecha)->timezone('America/Caracas')->format('d/m/Y h:i A') }}</td>
                        <td>{{ $esVenta ? $fila->nombre_cliente : $fila->nombre_proveedor }}</td>
                        <td class="text-end text-nowrap fw-semibold">{{ $simbolo }} {{ number_format((float) $fila->total, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
