@extends('layouts.master')

@section('titulo', 'Inicio')
@section('body-class', 'rocco-insights-page')

@section('contenido')
@php
    $acciones = [
        ['ventas', 'punto.index', 'Nueva venta', 'Abre el punto de venta', 'solar:cart-plus-outline', 'cyan'],
        ['inventario', 'articulos.create', 'Agregar producto', 'Registra una nueva referencia', 'solar:box-minimalistic-outline', 'blue'],
        ['ventas', 'pedidos-web.index', 'Pedidos web', 'Gestiona los pedidos de tu tienda', 'solar:bag-check-outline', 'purple'],
        ['compras', 'compras.nueva', 'Nueva compra', 'Inicia el registro de una compra', 'solar:clipboard-add-outline', 'slate'],
    ];
    $actividad = [];
    if ($acceso['ventas']) {
        $actividad['ventas'] = ['titulo' => 'Ventas', 'filas' => $pedidos, 'propias' => $UsuariosPedidos, 'ruta' => 'pedidos.index'];
    }
    if ($acceso['compras']) {
        $actividad['compras'] = ['titulo' => 'Compras', 'filas' => $ultimascompras, 'propias' => $UsuarioCompras, 'ruta' => 'ordenes-compra.index'];
    }
    $simbolo = config('roccocode.currency_symbol');
@endphp
<div class="dashboard-main-body rocco-home rocco-workspace">
    <header class="rocco-home__heading">
        <div>
            <span>{{ $tiendaMarca?->nombre ?? 'KobraYa' }}</span>
            <h1>Tu negocio de un vistazo</h1>
            <p>Hola, {{ auth()->user()->name }}. ¿Qué quieres hacer hoy?</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if(auth()->user()->administraEmpresa((int) session('empresa_actual')))
                <a href="{{ route('usuarios.index') }}" class="btn btn-outline-primary"><iconify-icon icon="solar:users-group-rounded-outline" aria-hidden="true"></iconify-icon> Gestionar usuarios</a>
            @endif
            <span class="rocco-home__date">
                <iconify-icon icon="solar:calendar-date-outline" aria-hidden="true"></iconify-icon>
                {{ $fechaLocal->format('d/m/Y') }}
            </span>
        </div>
    </header>

    @if(auth()->user()->esSuperadministrador())
        <section class="kobraya-global-access" aria-label="Administración global">
            <div><span>SUPERADMINISTRADOR</span><strong>Acceso a todos los negocios</strong><p>Selecciona cualquier sucursal para revisar su operación. El resumen inferior corresponde a la sucursal activa.</p></div>
            <nav aria-label="Gestión de plataforma"><a href="{{ route('empresas.index') }}">Empresas y sucursales →</a><a href="{{ route('plataforma.tiendas.index') }}">Tiendas y licencias →</a><a href="{{ route('usuarios.index') }}">Todos los usuarios →</a></nav>
        </section>
    @endif

    @if ($alertasCierre)
        <div class="rocco-cash-alert" role="status"><i class="ri-error-warning-line" aria-hidden="true"></i><div><strong>{{ $alertasCierre }} {{ $alertasCierre === 1 ? 'cierre con diferencias' : 'cierres con diferencias' }}</strong><p>Hay faltantes o sobrantes de efectivo pendientes de revisión.</p></div><a href="{{ route('cierres-caja.index', ['revision' => 'PENDIENTE']) }}" class="btn btn-outline-danger">Revisar cierres</a></div>
    @endif

    @if ($acceso['ventas'] || $acceso['inventario'] || $acceso['compras'])
        <nav class="rocco-workspace__actions" aria-label="Acciones rápidas">
            @foreach ($acciones as [$permiso, $ruta, $titulo, $descripcion, $icono, $tono])
                @if ($acceso[$permiso] && auth()->user()->puedeAccederRuta($ruta))
                    <a class="rocco-workspace__action rocco-workspace__action--{{ $tono }}" href="{{ route($ruta) }}">
                        <span class="rocco-workspace__action-icon"><iconify-icon icon="{{ $icono }}" aria-hidden="true"></iconify-icon></span>
                        <span><strong>{{ $titulo }}</strong><small>{{ $descripcion }}</small></span>
                        <iconify-icon class="rocco-workspace__arrow" icon="solar:arrow-right-linear" aria-hidden="true"></iconify-icon>
                    </a>
                @endif
            @endforeach
        </nav>
    @endif

    @if (count($indicadores))
        <section aria-labelledby="resumen-operacion">
            <div class="rocco-workspace__section-heading">
                <div>
                    <h2 id="resumen-operacion">Resumen de la operación</h2>
                    <p>{{ $inicio->format('d/m/Y') }}@if ($periodo !== 'hoy') – {{ $fechaLocal->format('d/m/Y') }}@endif</p>
                </div>
                <nav class="rocco-workspace__periods" aria-label="Período del resumen">
                    @foreach ($periodos as $valor => $etiqueta)
                        <a href="{{ route('inicio', ['periodo' => $valor]) }}" @if ((string) $valor === $periodo) aria-current="true" @endif>{{ $etiqueta }}</a>
                    @endforeach
                </nav>
            </div>
            <div class="rocco-home-metrics">
                @foreach ($indicadores as $indicador)
                    <article class="rocco-home-metric rocco-home-metric--{{ $indicador['tono'] }}">
                        <div class="rocco-home-metric__top">
                            <span class="rocco-home-metric__icon"><iconify-icon icon="{{ $indicador['icono'] }}" aria-hidden="true"></iconify-icon></span>
                            <span class="rocco-home-metric__period">{{ $indicador['monetario'] || $indicador['titulo'] === 'Presupuestos' ? $periodos[$periodo] : 'Catálogo actual' }}</span>
                        </div>
                        <span class="rocco-home-metric__label">{{ $indicador['titulo'] }}</span>
                        <strong>{{ $indicador['monetario'] ? $indicador['moneda'].' ' : '' }}{{ number_format((float) $indicador['valor'], $indicador['monetario'] ? 2 : 0, ',', '.') }}</strong>
                        <div class="rocco-home-metric__footer">
                            @if ($indicador['monetario'])
                                @php($variacion = $indicador['variacion'])
                                <span class="rocco-trend {{ $variacion > 0 ? 'rocco-trend--up' : ($variacion < 0 ? 'rocco-trend--down' : '') }}" title="Comparación con el período anterior">
                                    {{ $variacion === null ? 'Sin base previa' : ($variacion == 0 ? 'Sin cambios' : ($variacion > 0 ? '+' : '').number_format($variacion, 1, ',', '.').'%') }}
                                </span>
                            @else
                                <span class="rocco-trend">Tienda activa</span>
                            @endif
                            <a href="{{ route($indicador['ruta']) }}" aria-label="Ver {{ strtolower($indicador['titulo']) }}">Ver detalle <span aria-hidden="true">→</span></a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if (auth()->user()->puedeUsarModulo('reportes.ver'))
        <section class="rocco-profit-home" aria-labelledby="resultado-ventas">
            <div class="rocco-workspace__section-heading">
                <div><h2 id="resultado-ventas">Ganancias y pérdidas de ventas</h2><p>Resultado bruto del período seleccionado.</p></div>
                <a href="{{ route('reportes.rentabilidad.index', ['desde' => $inicio->format('Y-m-d'), 'hasta' => $fechaLocal->format('Y-m-d')]) }}" class="btn btn-outline-primary">Ver reporte por producto <i class="ri-arrow-right-line ms-1" aria-hidden="true"></i></a>
            </div>
            @include('Reportes.rentabilidad.resumen', ['resumen' => $rentabilidad])
            @if ($rentabilidad->isEmpty())
                <p class="rocco-profit-help">Cuando registres ventas, aquí verás sus ingresos, costos y resultado.</p>
            @else
                <p class="rocco-profit-help">Después de descuentos, sin IVA ni cargos de envío y antes de gastos operativos.</p>
            @endif
        </section>
        @include('Reportes.rentabilidad.facturacion')
        @include('partials.vencimientos-inicio')
        @include('Reportes.rentabilidad.movimiento')
    @endif

    @if ($actividad)
        <div class="rocco-home-grid {{ $acceso['ventas'] ? '' : 'rocco-workspace__grid--solo' }}">
            <section class="rocco-home-panel rocco-home-panel--activity" aria-labelledby="actividad-reciente">
                <div class="rocco-home-panel__header">
                    <div><span>Últimos registros</span><h2 id="actividad-reciente">Actividad reciente</h2></div>
                    @if (count($actividad) > 1)
                        <div class="nav rocco-home-tabs" role="tablist" aria-label="Tipo de actividad">
                            @foreach ($actividad as $clave => $grupo)
                                <button class="{{ $loop->first ? 'active' : '' }}" id="tab-{{ $clave }}" data-bs-toggle="tab" data-bs-target="#actividad-{{ $clave }}" type="button" role="tab" aria-controls="actividad-{{ $clave }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $grupo['titulo'] }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="tab-content">
                    @foreach ($actividad as $clave => $grupo)
                        <div class="tab-pane {{ $loop->first ? 'show active' : '' }}" id="actividad-{{ $clave }}" @if (count($actividad) > 1) role="tabpanel" aria-labelledby="tab-{{ $clave }}" tabindex="0" @endif>
                            @include('partials.actividad-inicio', ['filas' => $grupo['filas'], 'esVenta' => $clave === 'ventas'])
                            <a href="{{ route($grupo['ruta']) }}" class="rocco-home-panel__all">{{ $clave === 'ventas' ? 'Ver ventas' : 'Ver compras registradas' }} <iconify-icon icon="solar:arrow-right-linear" aria-hidden="true"></iconify-icon></a>
                        </div>
                    @endforeach
                </div>
            </section>
            @if ($acceso['ventas'])
                <aside class="rocco-home-panel rocco-workspace__pending" aria-labelledby="por-atender">
                    <div class="rocco-home-panel__header"><div><span>Tienda en línea</span><h2 id="por-atender">Pedidos por confirmar</h2></div></div>
                    <div class="rocco-workspace__pending-body">
                        <span class="rocco-home-metric__icon"><iconify-icon icon="solar:bag-check-outline" aria-hidden="true"></iconify-icon></span>
                        <strong>{{ $pedidosPendientes }}</strong>
                        <p>{{ $pedidosPendientes ? 'Pedidos web con una reserva vigente que esperan tu confirmación.' : 'No hay pedidos web pendientes con reserva vigente.' }}</p>
                        <a href="{{ route('pedidos-web.index', ['estado' => 'PENDIENTE']) }}">Revisar pedidos <span aria-hidden="true">→</span></a>
                    </div>
                </aside>
            @endif
        </div>

        <details class="rocco-home-personal">
            <summary><span><iconify-icon icon="solar:user-check-outline" aria-hidden="true"></iconify-icon><span><strong>Mi actividad</strong><small>Tus movimientos registrados</small></span></span><iconify-icon icon="solar:alt-arrow-down-linear" aria-hidden="true"></iconify-icon></summary>
            <div class="rocco-home-personal__body">
                @foreach ($actividad as $clave => $grupo)
                    <section>
                        <h3>Mis {{ strtolower($grupo['titulo']) }} recientes</h3>
                        @include('partials.actividad-inicio', ['filas' => $grupo['propias'], 'esVenta' => $clave === 'ventas'])
                    </section>
                @endforeach
            </div>
        </details>
    @elseif (!count($indicadores))
        <p class="rocco-workspace__empty">Encuentra los módulos disponibles para tu cuenta en el menú lateral.</p>
    @endif
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/inicio-informes.js') }}?v={{ filemtime(public_path('assets/js/inicio-informes.js')) }}"></script>
@endsection
