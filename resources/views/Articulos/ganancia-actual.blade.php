<div class="rocco-profit-feedback" data-profit-feedback="{{ $campoPrecio }}" data-estado="pendiente">
    <div class="rocco-profit-feedback__heading">
        <span>Ganancia</span>
        <output id="ganancia-actual-{{ $campoPrecio }}" for="precio_compra {{ $campoPrecio }}" data-ganancia-actual="{{ $campoPrecio }}" aria-live="polite" aria-atomic="true">—</output>
    </div>
    <p data-profit-message>Ingresa costo y precio para ver la ganancia.</p>
</div>
