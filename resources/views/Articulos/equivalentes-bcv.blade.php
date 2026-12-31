@php
    $tasaPrecioBcv = app(\App\Services\TasaBcv::class)->vigente();
    $monedaEquivalente = $monedaCatalogo === 'USD' ? 'VES' : 'USD';
    $factorPrecioBcv = $tasaPrecioBcv && in_array($monedaCatalogo,['USD','VES'],true)
        ? ($monedaCatalogo === 'USD' ? (float)$tasaPrecioBcv->bs_por_usd : 1/(float)$tasaPrecioBcv->bs_por_usd) : null;
@endphp
<div class="rocco-price-equivalents mt-16" data-precios-bcv data-factor="{{ $factorPrecioBcv }}" data-moneda="{{ $monedaEquivalente }}">
    <div class="rocco-price-equivalents__heading"><strong>Equivalente en {{ $monedaEquivalente === 'VES' ? 'bolívares (Bs.)' : 'dólares (USD)' }}</strong>
        @if($factorPrecioBcv !== null)<span>1 USD = Bs. {{ number_format($tasaPrecioBcv->bs_por_usd,4,',','.') }} · BCV {{ \Carbon\Carbon::parse($tasaPrecioBcv->fecha_valor)->format('d/m/Y') }}</span>
        @else<span>No hay una tasa BCV disponible para calcular el equivalente. Actualízala en Configuración → Monedas.</span>@endif
    </div>
    <div class="rocco-price-equivalents__grid">
        @foreach(['precio_compra'=>'Costo de compra','precio'=>'Al detal','precio_mayor'=>'Al mayor'] as $campo=>$nombre)
        <div><span>{{ $nombre }}</span><output for="{{ $campo }}" data-equivalente="{{ $campo }}">—</output></div>
        @endforeach
    </div>
    <small>Equivalente de los importes escritos: <span data-bcv-iva>los precios de venta no incluyen IVA</span>. Las operaciones anteriores conservan su tasa histórica.</small>
</div>
