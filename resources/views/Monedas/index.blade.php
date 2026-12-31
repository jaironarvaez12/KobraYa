@extends('layouts.master')

@section('titulo', 'Monedas')

@section('contenido')
@php($puedeAdministrar = auth()->user()->hasRole('administrador'))
<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjError')
    @include('mensajes.MsjValidacion')

    <x-operacion-encabezado area="Configuración financiera" titulo="Monedas y tasas"
        descripcion="Consulta la tasa del BCV y administra las monedas de esta sucursal.">
        @if($puedeAdministrar)
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevaMoneda"><i class="ri-add-line me-1"></i>Nueva moneda</button>
        @endif
    </x-operacion-encabezado>

    <section class="card mb-24" aria-labelledby="tasa-bcv-titulo">
        <div class="card-body p-4">
            <div class="row g-4 align-items-start">
                <div class="col-12 col-xl-7">
                    <span class="rocco-eyebrow">DÓLAR OFICIAL</span>
                    <h2 class="h5 mt-2 mb-2 text-break" id="tasa-bcv-titulo">{{ $vigente ? '1 USD = Bs. '.number_format($vigente->bs_por_usd, 8, ',', '.') : 'Tasa pendiente de verificación' }}</h2>
                    @if($vigente)
                        <p class="mb-1">Fecha valor: <strong>{{ \Carbon\CarbonImmutable::parse($vigente->fecha_valor)->format('d/m/Y') }}</strong></p>
                        <p class="text-secondary-light text-sm mb-2">Verificada el {{ \Carbon\CarbonImmutable::parse($vigente->verificada_en)->setTimezone('America/Caracas')->format('d/m/Y H:i') }} (Caracas).</p>
                    @endif
                    <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
                        <a href="https://www.bcv.org.ve/" class="text-sm text-primary-600" target="_blank" rel="noopener noreferrer">Banco Central de Venezuela <i class="ri-external-link-line" aria-hidden="true"></i></a>
                        @if($puedeAdministrar)
                            <form method="POST" action="{{ route('monedas.bcv.sincronizar') }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary"><i class="ri-refresh-line me-1" aria-hidden="true"></i>Actualizar tasa</button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="col-12 col-xl-5">
                    <div class="border rounded-3 p-3">
                        <form method="GET" action="{{ route('monedas.index') }}">
                            <label class="form-label" for="fecha-bcv">Consultar tasa por fecha</label>
                            <div class="row g-2 align-items-center">
                                <div class="col-12 col-sm">
                                    <input class="form-control w-100" type="date" id="fecha-bcv" name="fecha" value="{{ $fecha }}" max="{{ $hoy }}" required>
                                </div>
                                <div class="col-12 col-sm-auto">
                                    <button class="btn btn-outline-primary w-100">Consultar</button>
                                </div>
                            </div>
                        </form>
                        @if($fecha)
                            <p class="text-sm mt-3 mb-0" role="status">
                                @if($consultada)
                                    {{ $consultada->fecha_valor === $fecha ? 'Tasa publicada para esa fecha:' : 'Última tasa disponible en el historial hasta esa fecha:' }}
                                    <strong>1 USD = Bs. {{ number_format($consultada->bs_por_usd, 8, ',', '.') }}</strong>
                                    <span class="d-block mt-1">Fecha valor: {{ \Carbon\CarbonImmutable::parse($consultada->fecha_valor)->format('d/m/Y') }}</span>
                                @else
                                    No hay una tasa oficial guardada para esa fecha ni para fechas anteriores.
                                @endif
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="card basic-data-table mb-24" aria-labelledby="monedas-tienda-titulo">
        <div class="card-header">
            <div>
                <h2 class="h6" id="monedas-tienda-titulo">Monedas de la tienda</h2>
                <p class="text-secondary-light text-sm mt-2 mb-0">Bolívares y dólares siempre están activos. Las tasas de esta tabla se expresan respecto a la moneda principal.</p>
            </div>
        </div>
            <div class="table-responsive" role="region" aria-labelledby="monedas-tienda-titulo" tabindex="0">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Moneda</th><th scope="col">Código</th><th scope="col">Símbolo</th><th scope="col">Tasa</th><th scope="col">Decimales</th><th scope="col">Estado</th>@if($puedeAdministrar)<th scope="col" class="text-end">Acciones</th>@endif</tr></thead>
                    <tbody>
                    @forelse($monedas as $moneda)
                        <tr>
                            <td>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <strong>{{ $moneda->nombre_moneda }}</strong>
                                    @if($moneda->es_principal)<span class="badge bg-primary-focus text-primary-600">Principal</span>@endif
                                </div>
                            </td>
                            <td><span class="rocco-code-pill">{{ $moneda->abreviatura_moneda }}</span></td>
                            <td>{{ $moneda->simbolo_moneda }}</td>
                            <td>{{ $moneda->tasa_cambio === null ? 'Pendiente' : number_format((float) $moneda->tasa_cambio, 8, ',', '.') }}</td>
                            <td>{{ $moneda->decimales }}</td>
                            <td><span class="badge {{ $moneda->activo === 'SI' ? 'bg-success-focus text-success-600' : 'bg-neutral-200 text-neutral-600' }}">{{ $moneda->activo === 'SI' ? 'Activa' : 'Inactiva' }}</span></td>
                            @if($puedeAdministrar)
                                <td class="text-end">
                                    @php($esBase = in_array($moneda->abreviatura_moneda, ['VES', 'USD'], true))
                                    <div class="d-inline-flex flex-wrap gap-2">
                                        @unless($esBase)
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editarMoneda{{ $moneda->id_moneda }}">Editar</button>
                                        @endunless
                                        @if(!$moneda->es_principal && $moneda->activo === 'SI')
                                            <form method="POST" action="{{ route('monedas.principal', $moneda) }}" onsubmit="return confirm('El catálogo se convertirá a la moneda elegida con la tasa BCV registrada. Los documentos y saldos anteriores conservarán su moneda. ¿Deseas continuar?')">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-secondary text-nowrap">Hacer principal</button>
                                            </form>
                                        @endif
                                        @if(!$moneda->es_principal && !$esBase)
                                            <form method="POST" action="{{ route('monedas.estado', $moneda) }}">@csrf<button class="btn btn-sm btn-light">{{ $moneda->activo === 'SI' ? 'Desactivar' : 'Activar' }}</button></form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $puedeAdministrar ? 7 : 6 }}" class="rocco-empty-state"><i class="ri-exchange-dollar-line"></i><span>No hay monedas configuradas.</span></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @if($puedeAdministrar)
            <div class="card-footer px-4 py-3">
                <p class="text-secondary-light text-sm mb-0"><i class="ri-information-line me-1" aria-hidden="true"></i>Moneda del catálogo: <strong>{{ $monedaCatalogo }}</strong>. La moneda principal se utiliza para cargar precios, vender y comprar. Al cambiar entre Bs. y USD, el catálogo se convierte con respaldo de sus importes. Los precios quedan fijos en la moneda elegida; su equivalente varía con la tasa BCV. Los documentos y saldos anteriores conservan su moneda y tasa.</p>
            </div>
        @endif
    </section>
    <section class="card basic-data-table" aria-labelledby="historial-bcv-titulo">
        <div class="card-header"><h2 class="h6" id="historial-bcv-titulo">Historial oficial del dólar</h2></div>
        <div class="table-responsive" role="region" aria-labelledby="historial-bcv-titulo" tabindex="0">
            <table class="table align-middle mb-0">
                <thead><tr><th scope="col">Fecha valor</th><th scope="col">Bolívares por dólar</th><th scope="col">Estado</th></tr></thead>
                <tbody>
                    @forelse($historial as $registro)
                        <tr>
                            <td>{{ \Carbon\CarbonImmutable::parse($registro->fecha_valor)->format('d/m/Y') }}</td>
                            <td>Bs. {{ number_format($registro->bs_por_usd, 8, ',', '.') }}</td>
                            <td>{{ $registro->fecha_valor > $hoy ? 'Próxima' : ($registro->fecha_valor === $vigente?->fecha_valor ? 'Vigente' : 'Histórica') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center py-3">Aún no hay publicaciones verificadas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($historial->hasPages())<div class="card-body">{{ $historial->links() }}</div>@endif
    </section>
</div>

@if($puedeAdministrar)
<div class="modal fade" id="nuevaMoneda" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('monedas.store') }}">@csrf<div class="modal-header"><h5 class="modal-title">Nueva moneda</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3">@include('Monedas.partials.form', ['moneda' => null])</div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar moneda</button></div></form></div></div></div>

@foreach($monedas->reject(fn ($m) => in_array($m->abreviatura_moneda, ['VES', 'USD'], true)) as $moneda)
<div class="modal fade" id="editarMoneda{{ $moneda->id_moneda }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('monedas.update', $moneda) }}">@csrf @method('PUT')<div class="modal-header"><h5 class="modal-title">Editar {{ $moneda->abreviatura_moneda }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3">@include('Monedas.partials.form', ['moneda' => $moneda])</div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Actualizar</button></div></form></div></div></div>
@endforeach
@endif
@endsection
