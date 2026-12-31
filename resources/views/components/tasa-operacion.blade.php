@props(['documento', 'imprimir' => false])
@php
    $tasa = (float) ($documento->bcv_bs_por_usd ?? 0);
    $moneda = $documento->moneda_operacion ?? null;
    $total = $documento->total ?? null;
    $equivalente = $tasa > 0 && $total !== null ? match ($moneda) {
        'VES' => 'USD '.number_format((float) $total / $tasa, 2, ',', '.'),
        'USD' => 'Bs. '.number_format((float) $total * $tasa, 2, ',', '.'),
        default => null,
    } : null;
@endphp
@if($tasa > 0)
    <div @class(['alert rocco-info-banner mb-24' => !$imprimir])>
        <div>
            <strong>Tasa BCV registrada:</strong> 1 USD = Bs. {{ number_format($tasa, 8, ',', '.') }}
            <span> · Fecha valor: {{ \Carbon\CarbonImmutable::parse($documento->bcv_fecha_valor)->format('d/m/Y') }}</span>
            @if($equivalente)<br><span>Equivalente del total: {{ $equivalente }}</span>@endif
        </div>
    </div>
@elseif(!$imprimir)
    <p class="text-secondary-light mb-24">Sin tasa BCV guardada para esta operación.</p>
@endif
