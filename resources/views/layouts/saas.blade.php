<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Roccocode SaaS · @yield('titulo')</title>
  <link rel="icon" href="{{ asset('assets/images/roccocode-brand.png') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/remixicon.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/lib/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/roccocode-theme.css') }}?v={{ filemtime(public_path('assets/css/roccocode-theme.css')) }}">
</head>
<body class="saas-shell @yield('body-class')">
  <aside class="saas-sidebar">
    <a href="{{ route('plataforma.inicio') }}" class="saas-brand">
      <img src="{{ asset('assets/images/roccocode-brand.png') }}" alt="Roccocode">
      <span><strong>Roccocode</strong><small>Administración SaaS</small></span>
    </a>
    <nav>
      <a href="{{ route('plataforma.inicio') }}" class="{{ request()->routeIs('plataforma.inicio') ? 'active' : '' }}"><i class="ri-dashboard-line"></i> Resumen</a>
      <a href="{{ route('plataforma.tiendas.index') }}" class="{{ request()->routeIs('plataforma.tiendas.*') ? 'active' : '' }}"><i class="ri-building-line"></i> Clientes y tiendas</a>
      <a href="{{ route('plataforma.usuarios.index') }}" class="{{ request()->routeIs('plataforma.usuarios.*') ? 'active' : '' }}"><i class="ri-team-line"></i> Todos los usuarios</a>
      <a href="{{ route('plataforma.planes.index') }}" class="{{ request()->routeIs('plataforma.planes.*') ? 'active' : '' }}"><i class="ri-bank-card-line"></i> Planes</a>
      <a href="{{ route('plataforma.equipo.index') }}" class="{{ request()->routeIs('plataforma.equipo.*') ? 'active' : '' }}"><i class="ri-shield-user-line"></i> Equipo de plataforma</a>
      @if(!empty($tiendasUsuario) && count($tiendasUsuario))
        <a href="{{ route('inicio') }}"><i class="ri-store-2-line"></i> Ir al ERP</a>
      @endif
    </nav>
    <form action="{{ route('logout') }}" method="POST" class="mt-auto">@csrf<button class="btn btn-outline-light w-100"><i class="ri-logout-box-r-line"></i> Cerrar sesión</button></form>
  </aside>
  <main class="saas-main">
    <header class="saas-topbar">
      <div><span class="eyebrow">PLATAFORMA ROCCOCODE</span><strong>@yield('cabecera', 'Administración')</strong></div>
      <span class="saas-user">{{ Auth::user()->name }}</span>
    </header>
    <div class="saas-content">
      @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
      @if($errors->any())<div class="alert alert-danger"><strong>Revisa la información:</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
      @yield('contenido')
    </div>
  </main>
  <script src="{{ asset('assets/js/lib/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
