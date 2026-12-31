@extends('layouts.master')
@section('titulo', 'Restaurante y mesas')
@section('body-class', 'rocco-insights-page')
@section('contenido')
<div class="dashboard-main-body rocco-commercial">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjValidacion')
    <x-operacion-encabezado area="Ventas" titulo="Restaurante y mesas" descripcion="Abre una mesa, registra el consumo y cobra cuando tus clientes terminen.">
        <a class="btn btn-outline-primary" href="{{ route('restaurante.cocina') }}">Cocina y comandas</a>
        <a class="btn btn-outline-secondary" href="{{ route('punto.index', ['modo' => 'mostrador']) }}">Venta de mostrador</a>
        @if(auth()->user()->administraEmpresa((int)session('empresa_actual')) || auth()->user()->esSuperadministrador())
            <a class="btn btn-outline-primary" href="#configurar-mesas" data-configurar-mesas>Administrar mesas</a>
        @endif
    </x-operacion-encabezado>
    @unless($habilitado)
        <section class="rocco-restaurant-setup" aria-labelledby="activar-mesas-titulo">
            <div><h2 id="activar-mesas-titulo">Activa la atención por mesas</h2><p>Ya puedes preparar tus mesas. Para tomar pedidos, activa esta opción para tu empresa; las ventas de mostrador seguirán disponibles.</p></div>
            @if(auth()->user()->administraEmpresa((int)session('empresa_actual')) || auth()->user()->esSuperadministrador())
                <form action="{{ route('restaurante.activar') }}" method="POST">@csrf @method('PUT')<button class="btn btn-primary">Activar mesas</button></form>
            @else
                <p class="mb-0">Pide al administrador de tu empresa que active las mesas.</p>
            @endif
        </section>
    @endunless
    <ol class="rocco-restaurant-steps" aria-label="Cómo atender una mesa">
        <li><span>1</span><div><strong>Abre una mesa libre</strong><p>Indica cuántas personas vas a atender.</p></div></li>
        <li><span>2</span><div><strong>Añade y guarda el consumo</strong><p>Retoma la misma cuenta para agregar más productos.</p></div></li>
        <li><span>3</span><div><strong>Cobra al terminar</strong><p>Se registra la venta y la mesa vuelve a quedar libre.</p></div></li>
    </ol>
    <div class="rocco-commercial-metrics mb-24">
        <div><span>Mesas disponibles</span><strong>{{ $mesas->where('activa', true)->whereNull('cuenta_abierta_id')->count() }}</strong></div>
        <div><span>Mesas ocupadas</span><strong>{{ $mesas->whereNotNull('cuenta_abierta_id')->count() }}</strong></div>
        <div><span>Personas en mesas</span><strong>{{ $mesas->sum(fn($m) => $m->cuenta?->comensales ?? 0) }}</strong></div>
        <div><span>Zonas</span><strong>{{ $mesas->where('activa', true)->pluck('zona')->unique()->count() }}</strong></div>
    </div>
    <div class="rocco-tables-toolbar"><p><span class="rocco-table-dot"></span> Libre <span class="rocco-table-dot is-busy"></span> Ocupada</p><a href="{{ route('restaurante.index') }}" class="btn btn-outline-secondary btn-sm">Actualizar mesas</a></div>
    @forelse($mesas->where('activa', true)->groupBy('zona') as $zona => $grupo)
        <section class="rocco-table-zone" aria-label="{{ $zona }}">
            <h2>{{ $zona }}</h2>
            <div class="rocco-tables-grid">
                @foreach($grupo as $mesa)
                    @php($cuenta = $mesa->cuenta)
                    <article class="rocco-table-card {{ $cuenta ? 'is-busy' : '' }}">
                        <div class="rocco-table-card__top"><span class="rocco-table-symbol" aria-hidden="true"><i class="ri-restaurant-line"></i></span><span class="rocco-table-status">{{ $cuenta ? 'Ocupada' : 'Libre' }}</span></div>
                        <h3>{{ $mesa->nombre }}</h3>
                        @if($cuenta)
                            <p>{{ $cuenta->comensales }} personas · {{ $cuenta->created_at->locale('es')->diffForHumans() }}</p>
                            @if($cuenta->cliente_ocasional)<p>{{ $cuenta->cliente_ocasional }}</p>@endif
                            <strong class="rocco-table-amount">{{ $cuenta->moneda_mesa }} {{ number_format((float)($cuenta->totales['total'] ?? 0), 2, ',', '.') }}</strong>
                            <a class="btn btn-primary w-100" href="{{ route('punto.index', ['cuenta_mesa' => $cuenta->id]) }}">Ver cuenta</a>
                            @if(auth()->user()->puedeAccederRuta('restaurante.cancelar', 'POST'))
                            <form method="POST" action="{{ route('restaurante.cancelar', $cuenta) }}" class="mt-2" data-confirmar-mesa="¿Anular esta cuenta sin cobrar y liberar la mesa?">@csrf<input type="hidden" name="version" value="{{ $cuenta->version }}"><button class="btn btn-outline-danger btn-sm w-100">Anular cuenta</button></form>
                            @endif
                        @else
                            <p>Hasta {{ $mesa->capacidad }} personas</p><span class="rocco-table-amount">{{ $habilitado ? 'Lista para atender' : 'Mesa configurada' }}</span>
                            @if($habilitado)
                                <button type="button" class="btn btn-outline-primary w-100" data-abrir-mesa data-url="{{ route('restaurante.abrir', $mesa) }}" data-nombre="{{ $mesa->nombre }}" data-bs-toggle="modal" data-bs-target="#abrirMesaModal" @disabled(!auth()->user()->puedeAccederRuta('restaurante.abrir', 'POST'))>Abrir mesa</button>
                            @else
                                <p>Activa la atención por mesas con el botón de arriba para comenzar.</p>
                            @endif
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @empty
        <section class="rocco-insights-panel mb-24"><div class="rocco-commercial-pad text-center"><i class="ri-restaurant-line fs-2" aria-hidden="true"></i><h2 class="fs-5 mt-3">Prepara tu salón</h2><p class="text-secondary-light">Crea las mesas por zona, por ejemplo Salón, Terraza o Barra.</p></div></section>
    @endforelse
    @if(auth()->user()->administraEmpresa((int)session('empresa_actual')) || auth()->user()->esSuperadministrador())
        <details class="rocco-insights-panel rocco-restaurant-admin mb-24" id="configurar-mesas" @if($mesas->isEmpty()) open @endif><summary><span>Administrar mesas</span><small>Crear mesas o cambiar nombre, zona y capacidad</small></summary>
            <div class="rocco-commercial-pad">
                <form method="POST" action="{{ route('restaurante.mesas.store') }}" class="rocco-table-editor">@csrf
                    <div><label for="mesa-nombre" class="form-label">Nombre *</label><input id="mesa-nombre" class="form-control" name="nombre" maxlength="60" placeholder="Ej. Mesa 1" required></div>
                    <div><label for="mesa-zona" class="form-label">Zona *</label><input id="mesa-zona" class="form-control" name="zona" maxlength="60" value="Salón" required></div>
                    <div><label for="mesa-capacidad" class="form-label">Personas *</label><input id="mesa-capacidad" class="form-control" type="number" name="capacidad" min="1" max="999" value="4" required></div>
                    <button class="btn btn-primary">Crear mesa</button>
                </form>
                @foreach($mesas as $mesa)
                    <details class="rocco-commercial-details mt-3"><summary>{{ $mesa->nombre }} · {{ $mesa->zona }} · {{ $mesa->activa ? 'Activa' : 'Inactiva' }}</summary>
                        @if($mesa->cuenta_abierta_id)<p class="mt-3 mb-0">Cierra la cuenta antes de modificar esta mesa.</p>@else
                            <form class="rocco-table-editor mt-3" method="POST" action="{{ route('restaurante.mesas.update', $mesa) }}">@csrf @method('PUT')
                                <div><label class="form-label" for="nombre-{{ $mesa->id }}">Nombre</label><input id="nombre-{{ $mesa->id }}" class="form-control" name="nombre" value="{{ $mesa->nombre }}" required maxlength="60"></div>
                                <div><label class="form-label" for="zona-{{ $mesa->id }}">Zona</label><input id="zona-{{ $mesa->id }}" class="form-control" name="zona" value="{{ $mesa->zona }}" required maxlength="60"></div>
                                <div><label class="form-label" for="capacidad-{{ $mesa->id }}">Personas</label><input id="capacidad-{{ $mesa->id }}" class="form-control" name="capacidad" type="number" min="1" max="999" value="{{ $mesa->capacidad }}" required></div>
                                <div><label class="form-label" for="activa-{{ $mesa->id }}">Estado</label><select class="form-select" name="activa" id="activa-{{ $mesa->id }}"><option value="1" @selected($mesa->activa)>Activa</option><option value="0" @selected(!$mesa->activa)>Inactiva</option></select></div>
                                <button class="btn btn-primary">Guardar</button>
                            </form>
                        @endif
                    </details>
                @endforeach
            </div>
        </details>
    @endif
    <section class="rocco-insights-panel"><header><h2>Últimas cuentas cerradas</h2></header><div class="table-responsive"><table class="table rocco-profit-table"><thead><tr><th>Mesa</th><th>Cierre</th><th>Estado</th><th>Total</th><th>Venta</th></tr></thead><tbody>
        @forelse($historial as $cuenta)<tr><td>{{ $cuenta->nombre }}</td><td>{{ $cuenta->cerrada_at?->timezone('America/Caracas')->format('d/m/Y H:i') }}</td><td>{{ $cuenta->estado === 'COMPLETADA' ? 'Procesada' : 'Anulada' }}</td><td>{{ $cuenta->moneda_mesa }} {{ number_format((float)($cuenta->totales['total'] ?? 0), 2, ',', '.') }}</td><td>@if($cuenta->venta_mesa_id && auth()->user()->puedeAccederRuta('pedidos.show'))<a href="{{ route('pedidos.show', $cuenta->venta_mesa_id) }}">Ver venta #{{ $cuenta->venta_mesa_id }}</a>@else — @endif</td></tr>
        @empty<tr><td colspan="5" class="text-center py-24 text-secondary-light">Aquí aparecerán las cuentas al cobrarlas o anularlas.</td></tr>@endforelse
    </tbody></table></div></section>
</div>
<div class="modal fade" id="abrirMesaModal" tabindex="-1" aria-labelledby="abrirMesaTitulo" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form method="POST" id="abrirMesaForm">@csrf
        <div class="modal-header"><h2 class="modal-title fs-5" id="abrirMesaTitulo">Abrir mesa</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body">
            <div class="row g-3">
                <div class="col-sm-8" data-mesa-nombre><label for="mesa-nombre-cliente" class="form-label">Nombre <span class="text-secondary-light fw-normal">(opcional)</span></label><input id="mesa-nombre-cliente" class="form-control" name="cliente_nombre" maxlength="120" placeholder="Ej. María"><small class="text-secondary-light" data-mesa-nombre-ayuda>Solo identifica esta cuenta; no registra al cliente.</small></div>
                <div class="col-sm-4"><label for="mesa-personas" class="form-label">Personas</label><input name="comensales" id="mesa-personas" class="form-control" type="number" min="1" max="999" value="1" required></div>
            </div>
            <div class="rocco-mesa-customer-choice mt-3"><label for="mesa-cliente-modo" class="form-label">Cliente</label><select id="mesa-cliente-modo" class="form-select" name="cliente_modo"><option value="OCASIONAL">Sin registrar</option><option value="NUEVO">Guardar como cliente nuevo</option><option value="REGISTRADO" @disabled($clientes->isEmpty())>Elegir cliente registrado</option></select></div>
            <div class="mt-3" data-mesa-registrado hidden><label for="mesa-cliente" class="form-label">Cliente registrado</label><select name="id_cliente" id="mesa-cliente" class="form-select" disabled><option value="">Selecciona un cliente</option>@foreach($clientes as $cliente)<option value="{{ $cliente->id_cliente }}">{{ $cliente->nombre_cliente }}</option>@endforeach</select></div>
            <details class="rocco-advanced mt-3"><summary>Más opciones</summary><div class="rocco-advanced__body">
                @if($almacenes->count() === 1)<input type="hidden" name="id_almacen" value="{{ $almacenes->first()->id_almacen }}"><p class="text-sm text-secondary-light">Depósito: {{ $almacenes->first()->nombre_almacen }}</p>
                @else<div class="mb-3"><label for="mesa-almacen" class="form-label">Depósito de consumo</label><select name="id_almacen" id="mesa-almacen" class="form-select" required>@foreach($almacenes as $almacen)<option value="{{ $almacen->id_almacen }}">{{ $almacen->nombre_almacen }}</option>@endforeach</select></div>@endif
                <label for="mesa-nota" class="form-label">Observaciones</label><textarea id="mesa-nota" class="form-control" name="nota_mesa" rows="2" maxlength="1000" placeholder="Indicación para la atención"></textarea>
            </div></details>
            @if($almacenes->isEmpty())<p class="text-danger mt-3">Crea un depósito para registrar el consumo.</p>@endif
        </div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary" @disabled($almacenes->isEmpty())>Abrir mesa</button></div>
    </form>
</div></div></div>
@endsection
@section('scripts')
<script>
document.querySelectorAll('[data-abrir-mesa]').forEach(button => button.addEventListener('click', () => {
    document.getElementById('abrirMesaForm').reset();
    actualizarClienteMesa();
    document.getElementById('abrirMesaForm').action = button.dataset.url;
    document.getElementById('abrirMesaTitulo').textContent = 'Abrir ' + button.dataset.nombre;
}));
document.querySelector('[data-configurar-mesas]')?.addEventListener('click', () => {
    document.getElementById('configurar-mesas').open = true;
});
function actualizarClienteMesa() {
    const modo = document.getElementById('mesa-cliente-modo').value;
    const nombre = document.getElementById('mesa-nombre-cliente');
    const cliente = document.getElementById('mesa-cliente');
    document.querySelector('[data-mesa-nombre]').hidden = modo === 'REGISTRADO';
    nombre.disabled = modo === 'REGISTRADO'; nombre.required = modo === 'NUEVO';
    document.querySelector('[data-mesa-registrado]').hidden = modo !== 'REGISTRADO';
    cliente.disabled = modo !== 'REGISTRADO'; cliente.required = modo === 'REGISTRADO';
    document.querySelector('[data-mesa-nombre-ayuda]').textContent = modo === 'NUEVO' ? 'Se guardará solo con su nombre. Puedes completar los datos después.' : 'Solo identifica esta cuenta; no registra al cliente.';
}
document.getElementById('mesa-cliente-modo').addEventListener('change', actualizarClienteMesa);
actualizarClienteMesa();
document.querySelectorAll('[data-confirmar-mesa]').forEach(form => form.addEventListener('submit', event => {
    if (!confirm(form.dataset.confirmarMesa)) event.preventDefault();
}));
</script>
@endsection
