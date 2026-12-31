@php
    $tieneRetiros = collect($comanda->lineas)->contains(fn($l) => $l['cantidad'] < 0);
    $tieneAltas = collect($comanda->lineas)->contains(fn($l) => $l['cantidad'] > 0);
    [$tituloEnvio, $detalleEnvio] = match (true) {
        $comanda->tipo === 'CANCELACION' => ['Cuenta anulada', 'Detener la preparación y confirmar recepción del aviso.'],
        $comanda->tipo === 'CONSUMO' => ['Pedido inicial', 'Preparar los productos indicados.'],
        $tieneRetiros && $tieneAltas => ['Cambios de preparación', 'Revisar los retiros y preparar las nuevas indicaciones.'],
        $tieneRetiros => ['Productos retirados', 'Revisar estas unidades antes de continuar la preparación.'],
        $tieneAltas => ['Productos añadidos', 'Preparar solo estas unidades adicionales.'],
        default => ['Nueva indicación de mesa', 'Revisar la indicación actualizada.'],
    };
@endphp
<div class="comanda-kind {{ $comanda->tipo === 'CANCELACION' ? 'is-cancellation' : '' }}"><strong>{{ $tituloEnvio }}</strong><p>{{ $detalleEnvio }}</p></div>
