@extends('layouts.master')

@section('titulo', 'Organización')

@section('contenido')
<div class="dashboard-main-body rocco-operation">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjError')
    <x-operacion-encabezado area="Configuración" titulo="Organización" descripcion="Una empresa reúne sus sucursales. Cada sucursal opera con su propio inventario y puede tener varios almacenes.">
        <a href="{{ route('empresas.create') }}" class="btn btn-primary">Nueva empresa</a>
    </x-operacion-encabezado>

    @forelse($empresas as $sucursales)
        @php
            $empresa = $sucursales->first()->empresa;
        @endphp
        <section id="empresa-{{ $empresa->id_empresa }}" class="card rocco-operation-list mb-24" aria-labelledby="titulo-empresa-{{ $empresa->id_empresa }}">
            <header class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <span class="rocco-page-heading__eyebrow">Empresa</span>
                    <h2 id="titulo-empresa-{{ $empresa->id_empresa }}" class="h5 mb-1">{{ $empresa->nombre }}</h2>
                    <p class="text-secondary-light text-sm mb-0">{{ $empresa->razon_social }} · RIF {{ $empresa->nif }}</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('empresas.edit', $empresa) }}" class="btn btn-outline-primary btn-sm">Editar empresa</a>
                    <a href="{{ route('tiendas.create', ['empresa' => $empresa->id_empresa]) }}" class="btn btn-primary btn-sm">Nueva sucursal</a>
                </div>
            </header>
            <div class="card-body">
                <ul class="list-unstyled mb-0 d-grid gap-3">
                    @foreach($sucursales as $sucursal)
                        @php
                            $actual = (int) session('tienda_actual') === $sucursal->id_tienda;
                            $operativa = $sucursal->estado_plataforma === 'ACTIVA' && $sucursal->suscripcion?->estaVigente();
                        @endphp
                        <li class="border rounded-3 p-3">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                                <div>
                                    <span class="rocco-page-heading__eyebrow">Sucursal</span>
                                    <h3 class="h6 mb-1">{{ $sucursal->nombre }}</h3>
                                    <p class="text-secondary-light text-sm mb-1">{{ $sucursal->direccion }} · {{ $sucursal->poblacion }}</p>
                                    @if($actual)<span class="rocco-operation-tag rocco-operation-tag--ok">Sucursal activa en esta sesión</span>@endif
                                    @unless($operativa)
                                        <span class="rocco-operation-tag rocco-operation-tag--muted">{{ $sucursal->suscripcion ? 'Acceso operativo deshabilitado' : 'Pendiente de activación' }}</span>
                                    @endunless
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('tiendas.edit', $sucursal) }}" class="btn btn-sm btn-outline-primary">Editar sucursal</a>
                                    @if($actual)
                                        <a href="{{ route('almacenes.index') }}" class="btn btn-sm btn-outline-primary">Gestionar almacenes</a>
                                    @elseif($operativa)
                                        <form method="POST" action="{{ route('cambiar.tienda') }}">
                                            @csrf
                                            <input type="hidden" name="tienda_id" value="{{ $sucursal->id_tienda }}">
                                            <input type="hidden" name="destino" value="almacenes">
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Entrar y ver almacenes</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                            <div class="border-top mt-3 pt-2">
                                <strong class="text-sm">Almacenes ({{ $sucursal->almacenes->count() }})</strong>
                                @forelse($sucursal->almacenes as $almacen)
                                    @if($loop->first)<ul class="mb-0 mt-1 ps-3">@endif
                                    <li class="text-sm">
                                        @if($actual)
                                            <a class="rocco-operation-link" href="{{ route('almacenes.edit', $almacen) }}">{{ $almacen->nombre_almacen }}</a>
                                        @else
                                            {{ $almacen->nombre_almacen }}
                                        @endif
                                    </li>
                                    @if($loop->last)</ul>@endif
                                @empty
                                    <p class="mb-0 text-secondary-light text-sm">Aún no hay almacenes registrados.</p>
                                @endforelse
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @empty
        <div class="card p-4">Todavía no tienes sucursales asignadas.</div>
    @endforelse
</div>
@endsection
