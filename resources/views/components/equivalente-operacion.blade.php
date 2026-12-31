@props(['origen'=>'#total_general','selectorMoneda'=>''])
@php($cotizacionOperacion=app(\App\Services\TasaBcv::class)->vigente())
<div class="rocco-operation-equivalent" data-equivalente-operacion data-origen="{{ $origen }}" data-selector-moneda="{{ $selectorMoneda }}" data-moneda="{{ config('roccocode.currency','VES') }}" data-tasa="{{ $cotizacionOperacion->bs_por_usd ?? '' }}">
    <span>Equivalente BCV: <strong data-importe-equivalente>—</strong></span>
    <small>{{ $cotizacionOperacion ? 'Fecha valor '.\Carbon\Carbon::parse($cotizacionOperacion->fecha_valor)->format('d/m/Y') : 'Actualiza la tasa BCV en Monedas para ver la conversión.' }}</small>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-equivalente-operacion]').forEach(panel => {
        if(panel.dataset.inicializado) return;
        panel.dataset.inicializado='1';
        const origen=document.querySelector(panel.dataset.origen);
        const selector=panel.dataset.selectorMoneda?document.querySelector(panel.dataset.selectorMoneda):null;
        const tasa=Number(panel.dataset.tasa), salida=panel.querySelector('[data-importe-equivalente]');
        const formato=new Intl.NumberFormat('es-VE',{minimumFractionDigits:2,maximumFractionDigits:2});
        const actualizar=()=>{
            let texto=(origen?.textContent||'0').trim().replace(/[^\d.,-]/g,'');
            if(texto.includes(',')) texto=texto.replace(/\./g,'').replace(',','.');
            const total=Number(texto), moneda=selector?.value||panel.dataset.moneda;
            salida.textContent=tasa>0&&Number.isFinite(total)&&['USD','VES'].includes(moneda)
                ?(moneda==='USD'?'Bs. ':'USD ')+formato.format(moneda==='USD'?total*tasa:total/tasa):'—';
        };
        if(origen) new MutationObserver(actualizar).observe(origen,{childList:true,subtree:true,characterData:true});
        selector?.addEventListener('change',actualizar); actualizar();
    });
});
</script>
