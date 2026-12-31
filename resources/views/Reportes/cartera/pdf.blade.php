<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>Estado de cuenta</title>
<style>
    @page { margin: 30px; }
    body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 10px; }
    h1 { font-size: 19px; margin: 0 0 8px; } h2 { font-size: 14px; } p { margin: 5px 0; }
    .muted, small { color: #64748b; } .heading { border-bottom: 2px solid #3882f6; padding-bottom: 12px; margin-bottom: 16px; }
    table { border-collapse: collapse; width: 100%; margin-top: 16px; } th { background: #eef2f7; text-align: left; }
    th, td { padding: 8px 6px; border-bottom: 1px solid #dbe3ed; } tr { page-break-inside: avoid; }
    .text-end { text-align: right; } .fw-semibold { font-weight: bold; } .text-danger-600 { color: #b91c1c; }
    .footer { margin-top: 20px; color: #64748b; font-size: 9px; }
</style></head><body>
<div class="heading"><h1>{{ $tienda->nombre }}</h1><p>{{ $tienda->empresa?->razon_social }}</p><p>RIF: {{ $tienda->empresa?->nif }} · {{ $tienda->direccion }}</p><p>{{ $tienda->telefono }} {{ $tienda->correo ? ' · '.$tienda->correo : '' }}</p></div>
<h2>Estado de cuenta · {{ $tipo === 'cobrar' ? 'Cuentas por cobrar' : 'Cuentas por pagar' }}</h2>
<p><strong>{{ $config['etiqueta'] }}:</strong> {{ $nombre }} · {{ $persona->dni }}</p><p>{{ $persona->direccion }}</p><p class="muted">Saldos actuales al {{ $fecha->format('d/m/Y') }}. Generado: {{ now('America/Caracas')->format('d/m/Y h:i A') }} (Venezuela).</p>
<table><thead><tr><th>Moneda</th><th class="text-end">Por vencer / vence hoy</th><th class="text-end">Vencido</th><th class="text-end">Saldo pendiente</th></tr></thead><tbody>
@forelse($resumen as $total)<tr><td>{{ $total->moneda }}</td><td class="text-end">{{ number_format((float) $total->vigente, 2, ',', '.') }}</td><td class="text-end">{{ number_format((float) $total->vencido, 2, ',', '.') }}</td><td class="text-end"><strong>{{ number_format((float) $total->saldo, 2, ',', '.') }}</strong></td></tr>@empty<tr><td colspan="4">Sin saldos pendientes.</td></tr>@endforelse
</tbody></table>
@include('Reportes.cartera.documentos')
<p class="footer">Estado de cuenta administrativo. No sustituye una factura ni un comprobante de pago. Los importes de distintas monedas se presentan por separado. Aplicado incluye pagos previos incorporados a cartera.</p>
</body></html>
