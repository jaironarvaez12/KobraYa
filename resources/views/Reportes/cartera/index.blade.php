@extends('layouts.master')
@php
    $titulo = $tipo === 'cobrar' ? 'Antigüedad de cuentas por cobrar' : 'Antigüedad de cuentas por pagar';
@endphp
@section('titulo', $titulo)
@section('contenido')
<div class="dashboard-main-body rocco-operation">
    <x-operacion-encabezado area="Reportes" :titulo="$titulo" :descripcion="'Saldos actuales al '.$fecha->format('d/m/Y').' · hora de Venezuela.'">
        <a class="btn btn-outline-primary" href="{{ route('reportes.cartera.exportar', ['tipo' => $tipo, ...request()->only('buscar', 'moneda', 'tramo')]) }}"><i class="ri-download-2-line me-1" aria-hidden="true"></i> Exportar CSV</a>
    </x-operacion-encabezado>
    @include('mensajes.MsjValidacion')
    <div class="card mb-24"><div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-lg-4"><label class="form-label" for="buscarCartera">Buscar {{ strtolower($config['etiqueta']) }}</label><input id="buscarCartera" name="buscar" class="form-control" maxlength="120" value="{{ request('buscar') }}" placeholder="Nombre o razón social"></div>
            <div class="col-lg-2 col-md-4"><label class="form-label" for="monedaCartera">Moneda</label><select id="monedaCartera" name="moneda" class="form-select"><option value="">Todas</option>@foreach($monedas as $moneda)<option value="{{ $moneda }}" @selected(request('moneda') === $moneda)>{{ $moneda }}</option>@endforeach</select></div>
            <div class="col-lg-3 col-md-4"><label class="form-label" for="tramoCartera">Vencimiento de los documentos</label><select id="tramoCartera" name="tramo" class="form-select"><option value="">Todos los pendientes</option><option value="vencida" @selected(request('tramo') === 'vencida')>Solo vencidos</option>@foreach($tramos as $valor => $etiqueta)<option value="{{ $valor }}" @selected(request('tramo') === $valor)>{{ $etiqueta }}</option>@endforeach</select></div>
            <div class="col-lg-3 col-md-4 d-flex gap-2"><button class="btn btn-primary">Consultar</button><a class="btn btn-light" href="{{ route('reportes.cartera.index', $tipo) }}">Limpiar</a></div>
        </form>
    </div></div>
    @include('Reportes.cartera.resumen')
    <div class="card rocco-operation-list">
        <div class="card-header"><h6 class="mb-1">Saldos por {{ strtolower($config['etiqueta']) }} y moneda</h6><p class="text-sm text-secondary-light mb-0">Cada importe corresponde a documentos pendientes. Las monedas se mantienen separadas y los filtros también se aplican a los totales.</p></div>
        <div class="card-body p-0"><div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>{{ $config['etiqueta'] }}</th><th>Moneda</th><th class="text-end">Docs.</th><th class="text-end">Por vencer</th><th class="text-end">1–30 días</th><th class="text-end">31–60 días</th><th class="text-end">61–90 días</th><th class="text-end">Más de 90</th><th class="text-end">Saldo</th><th>Detalle</th></tr></thead>
            <tbody>
            @forelse($filas as $fila)
                <tr>
                    <td class="fw-semibold">{{ $fila->nombre }}</td><td>{{ $fila->moneda }}</td><td class="text-end">{{ $fila->documentos }}</td>
                    @foreach(array_keys($tramos) as $campo)<td class="text-end text-nowrap {{ $campo !== 'vigente' && (float) $fila->$campo > 0 ? 'text-danger-600' : '' }}">{{ number_format((float) $fila->$campo, 2, ',', '.') }}</td>@endforeach
                    <td class="text-end text-nowrap fw-semibold">{{ number_format((float) $fila->saldo, 2, ',', '.') }}</td>
                    <td><a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('reportes.cartera.estado', ['tipo' => $tipo, 'tercero' => $fila->tercero_id, 'moneda' => $fila->moneda]) }}">Estado de cuenta</a></td>
                </tr>
            @empty
                <tr><td colspan="10"><div class="rocco-empty-state py-32"><iconify-icon icon="solar:document-text-outline" aria-hidden="true"></iconify-icon><strong>No hay deudas para estos filtros</strong><span>Prueba otra búsqueda o consulta las cuentas registradas en Finanzas.</span></div></td></tr>
            @endforelse
            </tbody>
        </table></div></div>
        @if($filas->hasPages())<div class="card-footer">{{ $filas->links() }}</div>@endif
    </div>
    <p class="text-sm text-secondary-light mt-16">Los documentos que vencen hoy aún están vigentes. Este reporte muestra el saldo actual; no reconstruye saldos históricos de fechas anteriores.</p>
</div>
@endsection
