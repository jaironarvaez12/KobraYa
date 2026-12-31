@php
  $esAdministradorTienda = Auth::user()?->administraEmpresa(session('empresa_actual'));
  $esRestaurante = \App\Models\ConfiguracionOperativa::paraEmpresa((int) session('empresa_actual'))->esRestaurante();
  $sidebarGroups = [
    [
      'label' => 'Configuración',
      'icon' => 'icon-park-outline:setting-two',
      'matches' => ['empresas.*', 'tiendas.*', 'almacenes.*', 'monedas.*', 'fiscal.*', 'facturacion-digital.*', 'impuestos.*', 'tarifas.*', 'configuracion-operativa.*', 'metodos_pagos.*', 'cashea.*', 'tienda.identidad.*', 'suscripcion.mi'],
      'items' => [
        ['route' => 'empresas.index', 'label' => 'Organización', 'match' => 'empresas.*', 'matches' => ['tiendas.*', 'almacenes.*']],
        ['route' => 'monedas.index', 'label' => 'Monedas y tasas', 'match' => 'monedas.*'],
        ['route' => 'fiscal.index', 'label' => 'Datos fiscales', 'match' => 'fiscal.*'],
        ['route' => 'facturacion-digital.index', 'label' => 'Facturación digital', 'match' => 'facturacion-digital.*'],
        ['route' => 'impuestos.index', 'label' => 'Impuestos', 'match' => 'impuestos.*'],
        ['route' => 'tarifas.index', 'label' => 'Tarifas', 'match' => 'tarifas.*'],
        ['route' => 'configuracion-operativa.edit', 'label' => 'Flujo operativo', 'match' => 'configuracion-operativa.*'],
        ['route' => 'metodos_pagos.index', 'label' => 'Métodos de pago', 'match' => 'metodos_pagos.*'],
        ['route' => 'cashea.index', 'label' => 'Cashea', 'match' => 'cashea.*'],
        ['route' => 'tienda.identidad.edit', 'label' => 'Identidad de tienda', 'match' => 'tienda.identidad.*'],
        ['route' => 'suscripcion.mi', 'label' => 'Mi suscripción', 'match' => 'suscripcion.mi'],
      ],
    ],
    [
      'label' => 'Finanzas',
      'icon' => 'solar:wallet-money-outline',
      'matches' => ['caja-chica.*', 'cajas.*', 'cartera.*', 'bancos.*', 'cierres-caja.*', 'gastos.*'],
      'items' => [
        ['route' => 'gastos.index', 'label' => 'Gastos fijos y variables', 'match' => 'gastos.*'],
        ['route' => 'bancos.index', 'label' => 'Cuentas bancarias', 'match' => 'bancos.*'],
        ['route' => 'cierres-caja.index', 'label' => 'Cierres de caja', 'match' => 'cierres-caja.*'],
        ['route' => 'cartera.cobrar.index', 'label' => 'Cuentas por cobrar', 'match' => 'cartera.cobrar.*'],
        ['route' => 'cartera.pagar.index', 'label' => 'Cuentas por pagar', 'match' => 'cartera.pagar.*'],
        ['route' => 'caja-chica.index', 'label' => 'Caja chica', 'match' => 'caja-chica.*'],
        ['route' => 'cajas.index', 'label' => 'Cajas de venta', 'match' => 'cajas.*', 'admin' => true],
      ],
    ],
    [
      'label' => 'Compras',
      'icon' => 'solar:cart-large-2-outline',
      'matches' => ['compras.nueva', 'solicitudes-compra.*', 'ordenes-compra.*', 'recepciones-compra.*', 'proveedores.*', 'comppedidos.*', 'facturascompras*', 'crearfacturacompra', 'verfacturacompra*'],
      'items' => [
        ['route' => 'compras.nueva', 'label' => 'Nueva compra', 'match' => 'compras.nueva'],
        ['route' => 'ordenes-compra.index', 'label' => 'Ver compras', 'match' => 'ordenes-compra.*', 'matches' => ['solicitudes-compra.*', 'recepciones-compra.*', 'comppedidos.*', 'facturascompras*', 'crearfacturacompra', 'verfacturacompra*']],
        ['route' => 'proveedores.index', 'label' => 'Proveedores', 'match' => 'proveedores.*'],
      ],
    ],
    [
      'label' => 'Ventas',
      'icon' => 'solar:hand-money-outline',
      'matches' => ['punto.*', 'restaurante.*', 'pedidos.*', 'ventas-espera.*', 'despachos-venta.*', 'pedidos-web.*', 'clientes.*', 'presupuestos.*', 'facturasventas'],
      'items' => [
        ['route' => 'punto.index', 'label' => 'Punto de venta', 'match' => 'punto.*'],
        ['route' => 'restaurante.index', 'label' => 'Restaurante y mesas', 'match' => 'restaurante.index', 'restaurante' => true],
        ['route' => 'restaurante.cocina', 'label' => 'Cocina y comandas', 'match' => 'restaurante.cocina', 'matches' => ['restaurante.comandas.*'], 'restaurante' => true],
        ['route' => 'pedidos.index', 'label' => 'Ver ventas', 'match' => 'pedidos.*', 'matches' => ['facturasventas']],
        ['route' => 'pedidos-web.index', 'label' => 'Pedidos de la tienda web', 'match' => 'pedidos-web.*'],
        ['route' => 'clientes.index', 'label' => 'Clientes', 'match' => 'clientes.*'],
        ['route' => 'presupuestos.index', 'label' => 'Presupuestos', 'match' => 'presupuestos.*'],
      ],
    ],
    [
      'label' => 'Inventario',
      'icon' => 'solar:box-minimalistic-outline',
      'matches' => ['articulos.*', 'inventario-operaciones.*', 'movimientos-inventario.*', 'categorias.*', 'unidades.*', 'cargararticulos'],
      'items' => [
        ['route' => 'articulos.index', 'label' => 'Productos', 'match' => 'articulos.*'],
        ['route' => 'inventario-operaciones.index', 'label' => 'Ajustes y traslados', 'match' => 'inventario-operaciones.*'],
        ['route' => 'movimientos-inventario.index', 'label' => 'Movimientos', 'match' => 'movimientos-inventario.*'],
        ['route' => 'categorias.index', 'label' => 'Categorías', 'match' => 'categorias.*'],
        ['route' => 'unidades.index', 'label' => 'Unidades', 'match' => 'unidades.*'],
        ['route' => 'cargararticulos', 'label' => 'Importar productos', 'match' => 'cargararticulos'],
      ],
    ],
    [
      'label' => 'Usuarios',
      'icon' => 'solar:users-group-rounded-outline',
      'matches' => ['usuarios.*', 'roles.*', 'permisos.*'],
      'items' => [
        ['route' => 'usuarios.index', 'label' => Auth::user()->esSuperadministrador() ? 'Todos los usuarios' : 'Lista de usuarios', 'match' => 'usuarios.index', 'matches' => ['usuarios.create', 'usuarios.edit', 'usuarios.show']],
        ['route' => 'usuarios.roles', 'label' => 'Roles y permisos', 'match' => 'usuarios.roles'],
      ],
    ],
    [
      'label' => 'Marketing', 'icon' => 'solar:chat-round-dots-outline', 'matches' => ['marketing.*'],
      'items' => [['route' => 'marketing.index', 'label' => 'Clientes y campañas', 'match' => 'marketing.*']],
    ],
    [
      'label' => 'Reportes',
      'icon' => 'solar:chart-2-outline',
      'matches' => ['reporteshistorialcajas', 'reporteshistorialcajadetalle', 'reportes.cartera.*', 'reportes.rentabilidad.*'],
      'items' => [
        ['route' => 'reportes.rentabilidad.index', 'label' => 'Ganancias de ventas', 'match' => 'reportes.rentabilidad.*'],
        ['route' => 'reportes.cartera.index', 'params' => ['tipo' => 'cobrar'], 'label' => 'Antigüedad de cobros', 'match' => 'reportes.cartera.*', 'tipo' => 'cobrar'],
        ['route' => 'reportes.cartera.index', 'params' => ['tipo' => 'pagar'], 'label' => 'Antigüedad de pagos', 'match' => 'reportes.cartera.*', 'tipo' => 'pagar'],
        ['route' => 'reporteshistorialcajas', 'label' => 'Historial de cajas', 'match' => 'reporteshistorialcajas'],
      ],
    ],
    ['label' => 'Marketing', 'icon' => 'solar:chat-round-line-outline', 'matches' => ['marketing.*'], 'items' => [
        ['route' => 'marketing.index', 'label' => 'Clientes y campañas', 'match' => 'marketing.*'],
    ]],
    [
      'label' => 'Tienda en línea',
      'icon' => 'solar:shop-2-outline',
      'matches' => ['tienda-web.*', 'delivery.*'],
      'items' => [
        ['route' => 'tienda-web.edit', 'label' => 'Configurar tienda', 'match' => 'tienda-web.*'],
        ['route' => 'delivery.edit', 'label' => 'Delivery y envíos', 'match' => 'delivery.*'],
      ],
    ],
  ];
  if (!$esAdministradorTienda) {
    $sidebarGroups = collect($sidebarGroups)
      ->reject(fn ($grupo) => in_array($grupo['label'], ['Usuarios', 'Tienda en línea'], true))
      ->map(function ($grupo) {
        if ($grupo['label'] === 'Configuración') {
          $grupo['items'] = array_filter($grupo['items'], fn ($item) => in_array($item['route'], ['impuestos.index', 'monedas.index'], true));
          $grupo['matches'] = ['impuestos.index', 'monedas.index'];
        }
        return $grupo;
      })
      ->filter(function ($grupo) {
        $permiso = ['Marketing' => 'marketing.operar', 'Finanzas' => 'cajas.operar', 'Compras' => 'compras.operar', 'Ventas' => 'ventas.operar', 'Inventario' => 'inventario.operar', 'Reportes' => 'reportes.ver', 'Configuración' => 'consultas.ver', 'Marketing' => 'marketing.operar'][$grupo['label']] ?? null;
        return $permiso !== null && Auth::user()->puedeUsarModulo($permiso);
      })
      ->values()->all();
  }
  $sidebarGroups = collect($sidebarGroups)->map(function ($grupo) use ($esRestaurante) {
      $grupo['items'] = array_filter($grupo['items'], fn ($item) => (empty($item['restaurante']) || $esRestaurante) && Auth::user()->puedeAccederRuta($item['route']));
      return $grupo;
  })->filter(fn ($grupo) => count($grupo['items']) > 0);
  $gruposPorNombre = $sidebarGroups->keyBy('label');
  $secciones = [
    'Operación' => ['Ventas', 'Inventario', 'Compras', 'Finanzas', 'Marketing', 'Reportes'],
    'Administración' => ['Tienda en línea', 'Configuración', 'Usuarios'],
  ];
@endphp

<aside class="sidebar" aria-label="Navegación principal">
  <button type="button" class="sidebar-close-btn" aria-label="Cerrar menú">
    <iconify-icon icon="radix-icons:cross-2" aria-hidden="true"></iconify-icon>
  </button>

  <div class="rocco-sidebar-header">
    <a href="{{ route('inicio') }}" class="sidebar-logo rocco-sidebar-brand" aria-label="KobraYa · Ir al inicio"><x-marca-kobraya variante="clara" :lema="true" /></a>
  </div>

  @auth
    @if(!empty($tiendasUsuario) && count($tiendasUsuario) > 0)
      <div class="panel-primary rocco-store-panel">
        <form method="POST" action="{{ route('cambiar.tienda') }}" class="w-100">
          @csrf
          <label for="tienda_id">{{ Auth::user()->esSuperadministrador() ? 'Todos los negocios · Sucursal activa' : 'Sucursal activa' }}</label>
          @if($empresaMarca ?? null)
            <small class="d-block text-white mb-2">{{ $empresaMarca->nombre }}</small>
          @endif
          <div class="rocco-store-panel__select">
            <iconify-icon icon="solar:shop-2-outline" aria-hidden="true"></iconify-icon>
            <select id="tienda_id" name="tienda_id" class="form-select select-on-primary" onchange="this.form.submit()" aria-label="Cambiar sucursal activa" data-search-placeholder="Buscar empresa o sucursal">
              @foreach ($tiendasUsuario->groupBy('empresa_id') as $sucursales)
                <optgroup label="{{ $sucursales->first()['empresa'] }}">
                  @foreach($sucursales as $t)
                    <option value="{{ $t['id'] }}" @selected((string) ($tiendaActual ?? '') === (string) $t['id'])>{{ $t['nombre'] }}</option>
                  @endforeach
                </optgroup>
              @endforeach
            </select>
          </div>
        </form>
      </div>
    @endif
  @endauth

  <div class="sidebar-menu-area">
    <ul class="sidebar-menu" id="sidebar-menu">
      @if(Auth::user()->esSuperadministrador())
        <li class="rocco-sidebar-section-label" aria-hidden="true">Administración global</li>
        <li><a href="{{ route('plataforma.inicio') }}"><iconify-icon icon="solar:shield-user-outline" class="menu-icon" aria-hidden="true"></iconify-icon><span>Panel de plataforma</span></a></li>
        <li><a href="{{ route('plataforma.tiendas.index') }}"><iconify-icon icon="solar:buildings-2-outline" class="menu-icon" aria-hidden="true"></iconify-icon><span>Todas las tiendas y locales</span></a></li>
      @endif
      <li class="rocco-sidebar-section-label" aria-hidden="true">Operación</li>
      <li class="rocco-sidebar-home">
        <a href="{{ route('inicio') }}" class="{{ request()->routeIs('inicio') ? 'active-page' : '' }}" @if(request()->routeIs('inicio')) aria-current="page" @endif>
          <iconify-icon icon="solar:home-2-outline" class="menu-icon" aria-hidden="true"></iconify-icon>
          <span>Inicio</span>
        </a>
      </li>

      @foreach($secciones as $seccion => $nombres)
        @if($seccion === 'Administración' && $esAdministradorTienda)
          <li class="rocco-sidebar-section-label rocco-sidebar-section-label--admin" aria-hidden="true">{{ $seccion }}</li>
        @endif
        @foreach($gruposPorNombre->only($nombres)->sortBy(fn ($grupo) => array_search($grupo['label'], $nombres, true)) as $group)
        @php
          $groupOpen = request()->routeIs(...$group['matches']);
          $submenuId = 'submenu-'.\Illuminate\Support\Str::slug($group['label']);
        @endphp
        <li class="dropdown {{ $groupOpen ? 'dropdown-open' : '' }}">
          <a href="#" class="rocco-sidebar-group-toggle" aria-controls="{{ $submenuId }}" aria-expanded="{{ $groupOpen ? 'true' : 'false' }}">
            <iconify-icon icon="{{ $group['icon'] }}" class="menu-icon" aria-hidden="true"></iconify-icon>
            <span>{{ $group['label'] }}</span>
          </a>
          <ul class="sidebar-submenu" id="{{ $submenuId }}" @if($groupOpen) style="display:block" @endif>
            @foreach($group['items'] as $item)
              @continue(!empty($item['admin']) && !$esAdministradorTienda)
              @php
                $itemActive = ($item['match'] && request()->routeIs($item['match'], ...($item['matches'] ?? [])))
                    && (!isset($item['tipo']) || request()->route('tipo') === $item['tipo']);
              @endphp
              <li>
                <a href="{{ route($item['route'], $item['params'] ?? []) }}" class="{{ $itemActive ? 'active-page' : '' }}" @if($itemActive) aria-current="page" @endif>
                  <span class="rocco-submenu-dot" aria-hidden="true"></span>
                  <span>{{ $item['label'] }}</span>
                </a>
              </li>
            @endforeach
          </ul>
        </li>
        @endforeach
      @endforeach
    </ul>
  </div>

  <div class="rocco-sidebar-footer">
    <iconify-icon icon="solar:shield-check-outline" aria-hidden="true"></iconify-icon>
    <span>Powered by Roccocode</span>
  </div>
</aside>
