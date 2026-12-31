@props(['variante' => 'normal', 'lema' => false])
<span {{ $attributes->class(['kobraya-brand', 'kobraya-brand--light' => $variante === 'clara']) }}>
    <img src="{{ asset('assets/images/kobraya/'.($variante === 'clara' ? 'simbolo-claro.svg' : 'simbolo.svg')) }}" alt="" width="48" height="45" aria-hidden="true">
    <span class="kobraya-brand__copy"><span class="kobraya-brand__name">Kobra<strong>Ya</strong></span>@if($lema)<small>Tu negocio, más fácil.</small>@endif</span>
</span>
