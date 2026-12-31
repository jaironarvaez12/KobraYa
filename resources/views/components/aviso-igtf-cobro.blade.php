@php
    $configCobroIgtf = \App\Models\ConfiguracionOperativa::paraEmpresa((int) session('empresa_actual'));
    $metodosIgtf = \App\Models\Metodos_PagosModel::where('id_tienda', session('tienda_actual'))->where('aplica_igtf', true)->pluck('id_metodo');
@endphp
@if($configCobroIgtf->igtf_activo)
<div class="alert alert-info" data-aviso-igtf>
    <strong>Montos aplicados a la venta</strong>
    <p class="mb-0">El IGTF se suma a los cobros sujetos: <strong data-importe-igtf>0,00</strong> adicionales en la moneda de esta operación. El total final incluirá este importe.</p>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.querySelector('#tabla_metodos');
    const destino = document.querySelector('[data-importe-igtf]');
    if (!tabla || !destino) return;
    const sujetos = @json($metodosIgtf->map(fn($id) => (int) $id)->all()); const tasa = @json((float) $configCobroIgtf->igtf_porcentaje);
    const actualizar = () => {
        let extra = 0;
        tabla.querySelectorAll('tbody tr').forEach(row => {
            const id = Number(row.querySelector('#id_metodo')?.textContent.trim());
            const monto = Number(row.querySelector('#monto')?.textContent.trim());
            if(sujetos.includes(id) && Number.isFinite(monto)) extra += Math.round(monto * tasa) / 100;
        });
        destino.textContent = new Intl.NumberFormat('es-VE', {minimumFractionDigits:2,maximumFractionDigits:2}).format(extra);
    };
    new MutationObserver(actualizar).observe(tabla,{childList:true,subtree:true,characterData:true}); actualizar();
});
</script>
@endpush
@endif
