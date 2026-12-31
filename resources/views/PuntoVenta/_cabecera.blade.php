<header class="navbar-header rocco-pos-header rocco-pos-header--compact">
    <div class="rocco-mesa-heading">
        <a href="{{ route($esRestaurante ? 'restaurante.index' : 'inicio') }}" class="rocco-mesa-back" aria-label="{{ $esRestaurante ? 'Volver a mesas' : 'Volver al inicio' }}" title="{{ $esRestaurante ? 'Volver a mesas' : 'Volver al inicio' }}"><img src="{{ asset('assets/images/kobraya/simbolo.svg') }}" alt="" width="24" height="24"></a>
        <div><span class="rocco-mesa-zone">{{ $cuentaMesa ? $cuentaMesa->mesa->zona : ($esRestaurante ? 'Restaurante' : 'Ventas') }}</span><h1 title="{{ $cuentaMesa?->nombre ?? 'Venta de mostrador' }}">{{ $cuentaMesa?->nombre ?? 'Mostrador' }}</h1></div>
    </div>
    <div class="rocco-pos-toolbar"><div class="rocco-pos-toolbar__fields {{ !$cuentaMesa ? 'rocco-pos-fields--counter' : '' }}">
        <div class="rocco-pos-field rocco-pos-field--client"><label for="id_cliente">Cliente</label>
            <select class="form-select select2" name="id_cliente" id="id_cliente" data-url-tarifa="{{ url('tarifaclientes') }}">
                @if($cuentaMesa && $cuentaMesa->id_cliente === null)<option value="0" data-ocasional="1" data-nombre="{{ $cuentaMesa->cliente_ocasional ?: 'Sin nombre' }}" data-direccion="" data-telefono="">{{ $cuentaMesa->cliente_ocasional ?: 'Sin nombre' }} · Sin registrar</option>@endif
                @foreach($clientes as $cliente)<option value="{{ $cliente->id_cliente }}" data-nombre="{{ $cliente->nombre_cliente }}" data-direccion="{{ $cliente->direccion }}" data-telefono="{{ $cliente->telefono }}" @selected($cliente->id_cliente == old('id_cliente'))>{{ $cliente->dni ? $cliente->dni.' · ' : '' }}{{ $cliente->nombre_cliente }}</option>@endforeach
            </select>
        </div>
        @if($cuentaMesa)<div class="rocco-pos-field rocco-mesa-people"><label for="mesa-comensales-pos">Personas</label><input id="mesa-comensales-pos" type="number" class="form-control" min="1" max="999" value="{{ $cuentaMesa->comensales }}"></div>@endif
    </div></div>
    <div class="collapse rocco-mesa-details" id="mesa-detalles"><div class="rocco-mesa-details__fields">
        @if($cuentaMesa)<div class="rocco-pos-field rocco-mesa-note"><label for="mesa-nota-pos">Observaciones de la mesa <span class="rocco-field-optional">(opcional)</span></label><input id="mesa-nota-pos" class="form-control" maxlength="1000" placeholder="Ej. Servir las bebidas primero" value="{{ $cuentaMesa->nota_mesa }}"></div>@endif
        <div class="rocco-pos-field"><label for="id_almacen">Almacén</label><select class="form-select" name="id_almacen" id="id_almacen" data-url="{{ url('obtener-articulos') }}">@foreach($almacenes as $almacen)<option value="{{ $almacen->id_almacen }}" @selected($almacen->id_almacen == old('id_almacen'))>{{ $almacen->nombre_almacen }}</option>@endforeach</select></div>
        <div id="barcode_tester" class="rocco-pos-field rocco-pos-field--barcode"><label for="barcode_test">Código de barras</label><div class="input-group"><input id="barcode_test" type="text" class="form-control" placeholder="Escanea o escribe"><button id="btn_test_scan" type="button" class="btn btn-primary" aria-label="Buscar código"><iconify-icon icon="solar:scanner-outline"></iconify-icon></button></div></div>
        <div class="rocco-pos-customer" id="clienteInfo" hidden><div class="table-responsive"><table class="table table-borderless mb-0" id="tabla_cliente"><tbody></tbody></table></div></div>
    </div></div>
    <div class="rocco-pos-toolbar__actions">
        <button type="button" class="btn rocco-mesa-details-toggle" data-bs-toggle="collapse" data-bs-target="#mesa-detalles" aria-expanded="false" aria-controls="mesa-detalles" aria-label="Opciones de la venta" title="Observaciones, almacén y lector"><span class="rocco-mesa-details-label">Detalles</span> <span aria-hidden="true">⋯</span></button>
        @if($esRestaurante)<a href="{{ route($cuentaMesa ? 'restaurante.cocina' : 'restaurante.index') }}" class="btn btn-outline-primary">{{ $cuentaMesa ? 'Ver cocina' : 'Mesas' }}</a>@endif
        <div class="dropdown rocco-mesa-cash"><button type="button" class="btn rocco-mesa-cash__toggle" data-bs-toggle="dropdown" aria-expanded="false">Caja <span aria-hidden="true">⌄</span></button><div class="dropdown-menu dropdown-menu-end">
            @unless($cuentaMesa)<button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#ventasEsperaModal">En espera ({{ $ventasEnEspera->count() }})</button>@endunless
            <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#historialModal">Ventas de caja</button><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalCierreCaja">Cerrar caja</button>
        </div></div>
        <div class="dropdown"><button type="button" class="rounded-circle" data-bs-toggle="dropdown" aria-label="Menú de usuario" aria-expanded="false"><img src="{{ asset('assets/images/use.png') }}" alt="" class="w-40-px h-40-px rounded-circle"></button><div class="dropdown-menu dropdown-menu-end"><span class="dropdown-item-text text-sm">{{ Auth::user()->name }}</span><a class="dropdown-item" href="{{ route('inicio') }}">Volver al inicio</a><form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="dropdown-item">Cerrar sesión</button></form></div></div>
    </div>
</header>
