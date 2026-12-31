<table class="table align-middle mb-0">
    <thead><tr><th>Documento</th><th>Emisión</th><th>Vencimiento</th><th>Estado</th><th>Moneda</th><th class="text-end">Original</th><th class="text-end">Aplicado</th><th class="text-end">Saldo actual</th></tr></thead>
    <tbody>
    @forelse($cuentas as $cuenta)
        @php
            $dias = (int) \Carbon\CarbonImmutable::parse($cuenta->fecha_vencimiento, 'America/Caracas')->startOfDay()->diffInDays($fecha, false);
            $pagada = (float) $cuenta->saldo <= 0;
        @endphp
        <tr>
            <td><strong>{{ $cuenta->numero_documento }}</strong><br><small>{{ $cuenta->origen_tipo }}</small></td>
            <td>{{ \Carbon\CarbonImmutable::parse($cuenta->fecha_emision)->format('d/m/Y') }}</td>
            <td>{{ \Carbon\CarbonImmutable::parse($cuenta->fecha_vencimiento)->format('d/m/Y') }}</td>
            <td><span class="badge {{ $pagada ? 'bg-success-focus text-success-600' : ($dias > 0 ? 'bg-danger-focus text-danger-600' : 'bg-warning-focus text-warning-700') }}">{{ $pagada ? 'Pagada' : ($dias > 0 ? $dias.' días vencida' : 'Vigente') }}</span></td>
            <td>{{ $cuenta->moneda }}</td><td class="text-end text-nowrap">{{ number_format((float) $cuenta->monto_original, 2, ',', '.') }}</td>
            <td class="text-end text-nowrap">{{ number_format((float) $cuenta->monto_original - (float) $cuenta->saldo, 2, ',', '.') }}</td><td class="text-end text-nowrap fw-semibold">{{ number_format((float) $cuenta->saldo, 2, ',', '.') }}</td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-center py-24">No hay documentos registrados para esta consulta.</td></tr>
    @endforelse
    </tbody>
</table>
