<div class="row g-3 mb-24">
    @forelse($resumen as $total)
        <div class="col-xl-4 col-md-6">
            <div class="rocco-kpi rocco-kpi--cyan h-100">
                <span class="text-sm text-secondary-light">Saldo pendiente · {{ $total->moneda }}</span>
                <h5 class="mt-8 mb-12">{{ $total->moneda }} {{ number_format((float) $total->saldo, 2, ',', '.') }}</h5>
                <div class="d-flex justify-content-between gap-2 text-sm"><span>Vencido</span><strong class="text-danger-600">{{ number_format((float) $total->vencido, 2, ',', '.') }}</strong></div>
                <div class="d-flex justify-content-between gap-2 text-sm mt-8"><span>Por vencer / vence hoy</span><strong>{{ number_format((float) $total->vigente, 2, ',', '.') }}</strong></div>
                <p class="text-xs text-secondary-light mb-0 mt-12">{{ $total->documentos }} documentos pendientes</p>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-info mb-0">No hay saldos pendientes para esta consulta.</div></div>
    @endforelse
</div>
