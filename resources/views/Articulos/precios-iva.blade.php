<div class="rocco-price-tax-summary rocco-price-tax-summary--compact" data-resumen-iva aria-live="polite" aria-atomic="true">
    <div class="rocco-price-tax-summary__title"><strong>El cliente paga por unidad</strong><span data-tasa-iva>Selecciona el impuesto</span></div>
    <div class="rocco-price-tax-summary__grid">
        @foreach(['precio' => 'Al detal', 'precio_mayor' => 'Al mayor'] as $campo => $nombre)
            <div data-desglose-iva="{{ $campo }}">
                <div class="rocco-price-final-line"><span>{{ $nombre }}</span><output for="{{ $campo }} precio_iva id_iva" data-iva-total>—</output></div>
                <details class="rocco-price-breakdown"><summary>Ver IVA</summary><dl><div><dt>Base sin IVA</dt><dd data-iva-base>—</dd></div><div><dt>IVA</dt><dd data-iva-monto>—</dd></div></dl></details>
            </div>
        @endforeach
    </div>
    <small>Incluye IVA. No incluye envío ni otros impuestos.</small>
</div>
