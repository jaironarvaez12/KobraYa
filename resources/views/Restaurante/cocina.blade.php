@extends('layouts.master')
@section('titulo', 'Cocina y comandas')
@section('body-class', 'rocco-insights-page')
@section('contenido')
<link rel="stylesheet" href="{{ asset('assets/css/comandas.css') }}?v={{ filemtime(public_path('assets/css/comandas.css')) }}">
<div class="dashboard-main-body rocco-commercial">
    @include('mensajes.MsjExitoso') @include('mensajes.MsjValidacion')
    <x-operacion-encabezado area="Restaurante" titulo="Cocina y comandas" descripcion="Prepara cada pedido con las indicaciones de su mesa. Las correcciones aparecen como nuevas comandas.">
        <a class="btn btn-outline-secondary" href="{{ route('restaurante.index') }}">Ver mesas</a>
        <a class="btn btn-primary" href="{{ request()->fullUrl() }}">Actualizar</a>
    </x-operacion-encabezado>
    <div class="rocco-kitchen-toolbar"><nav aria-label="Comandas"><a class="btn {{ request('ver') === 'todas' ? 'btn-outline-secondary' : 'btn-outline-primary' }}" href="{{ route('restaurante.cocina') }}">Por atender</a><a class="btn {{ request('ver') === 'todas' ? 'btn-outline-primary' : 'btn-outline-secondary' }}" href="{{ route('restaurante.cocina', ['ver' => 'todas']) }}">Historial</a></nav><small>Se actualiza cada 30 segundos mientras esta página esté visible.</small></div>
    <div class="rocco-kitchen-grid">
        @forelse($comandas as $comanda)
            @php
                $etiquetas = ['PENDIENTE'=>'Pendiente','PREPARANDO'=>'En preparación','LISTA'=>'Lista para servir','ENTREGADA'=>'Entregada','ANULADA'=>'Anulada'];
                $siguiente = $comanda->tipo === 'CANCELACION' ? ($comanda->estado === 'PENDIENTE' ? 'ENTREGADA' : null)
                    : (['PENDIENTE'=>'PREPARANDO','PREPARANDO'=>'LISTA','LISTA'=>'ENTREGADA'][$comanda->estado] ?? null);
                $acciones = ['PREPARANDO'=>'Comenzar preparación','LISTA'=>'Marcar lista','ENTREGADA'=>'Marcar entregada'];
            @endphp
            <article class="rocco-kitchen-ticket {{ $comanda->tipo === 'CANCELACION' ? 'is-cancelled' : '' }}" aria-label="{{ $comanda->codigo() }} {{ $comanda->mesa }}">
                <header><div><small>{{ $comanda->codigo() }} · {{ $comanda->zona }}</small><h2>{{ $comanda->mesa }}</h2></div><span class="rocco-kitchen-state" data-estado="{{ $comanda->estado }}">{{ $etiquetas[$comanda->estado] }}</span></header>
                <div class="rocco-kitchen-ticket__meta"><time datetime="{{ $comanda->created_at->toIso8601String() }}">{{ $comanda->created_at->timezone('America/Caracas')->format('d/m H:i') }}</time><span>{{ $comanda->creador?->name }}</span></div>
                <div class="comanda-kitchen-content">@include('Restaurante.comanda-tipo') @include('Restaurante.comanda-contenido')</div>
                <footer>
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('restaurante.comandas.show', $comanda) }}" target="_blank" rel="noopener">Ver / imprimir</a>
                    @if($siguiente && auth()->user()->puedeAccederRuta('restaurante.comandas.update', 'PATCH'))
                        <form method="POST" action="{{ route('restaurante.comandas.update', $comanda) }}">@csrf @method('PATCH')<input type="hidden" name="version" value="{{ $comanda->version }}"><input type="hidden" name="estado" value="{{ $siguiente }}"><button class="btn btn-primary btn-sm">{{ $comanda->tipo === 'CANCELACION' ? 'Confirmar leído' : $acciones[$siguiente] }}</button></form>
                    @endif
                </footer>
            </article>
        @empty
            <section class="rocco-insights-panel rocco-commercial-pad"><h2 class="fs-5">No hay comandas {{ request('ver') === 'todas' ? 'registradas' : 'por atender' }}</h2><p class="text-secondary-light mb-0">Desde la cuenta de una mesa, añade los productos y pulsa «Enviar a cocina».</p></section>
        @endforelse
    </div>
    <div class="mt-3">{{ $comandas->links() }}</div>
</div>
@endsection
@section('scripts')
<script>
let actualizandoComanda = false;
document.querySelectorAll('.rocco-kitchen-ticket form').forEach(form => form.addEventListener('submit', () => {
    actualizandoComanda = true; form.querySelector('button').disabled = true;
}));
setInterval(() => { if (!document.hidden && !actualizandoComanda) window.location.reload(); }, 30000);
</script>
@endsection
