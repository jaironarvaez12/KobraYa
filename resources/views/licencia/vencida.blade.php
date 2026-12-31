<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Acceso temporalmente deshabilitado</title><link rel="stylesheet" href="{{ asset('assets/css/lib/bootstrap.min.css') }}"><link rel="stylesheet" href="{{ asset('assets/css/kobraya-theme.css') }}?v={{ filemtime(public_path('assets/css/kobraya-theme.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/kobraya-identidad.css') }}?v={{ filemtime(public_path('assets/css/kobraya-identidad.css')) }}">
</head>

<body class="license-lock-screen"><main class="license-lock-card">
  <img src="{{ asset('assets/images/kobraya/simbolo.svg') }}" alt="KobraYa" class="license-lock-logo">
  <span class="license-lock-icon">!</span>
  @if(Auth::user()->administraEmpresa(session('empresa_actual'), incluyeGerente: true))
    <p class="eyebrow">LICENCIA DE {{ mb_strtoupper($tiendaMarca?->nombre ?? 'LA TIENDA') }}</p><h1>{{ $suscripcion ? 'El acceso de esta sucursal está deshabilitado' : 'Sucursal pendiente de activación' }}</h1><p>{{ $suscripcion ? 'Contacta con el proveedor para revisar el estado de tu licencia.' : 'Plataforma debe asignar una prueba o registrar el primer pago para habilitar la operación.' }}</p>
    <dl class="license-summary"><div><dt>Estado</dt><dd>{{ $suscripcion?->estado ?? 'SIN LICENCIA' }}</dd></div><div><dt>Plan</dt><dd>{{ $suscripcion?->plan?->nombre ?? ($suscripcion ? 'Prueba gratuita' : 'Sin asignar') }}</dd></div><div><dt>Vencimiento</dt><dd>{{ $suscripcion?->vence_en?->timezone(config('saas.display_timezone'))->format('d/m/Y H:i') ?? 'No disponible' }}</dd></div></dl>
    @if(config('saas.support_email'))<a class="btn rocco-primary-btn w-100" href="mailto:{{ config('saas.support_email') }}">Contactar soporte</a>@endif
  @else
    <p class="eyebrow">ACCESO TEMPORALMENTE DESHABILITADO</p><h1>No es posible ingresar a esta tienda.</h1><p>El acceso a esta tienda se encuentra temporalmente deshabilitado. Contacta al administrador de tu establecimiento.</p>
  @endif
  @if(!empty($tiendasUsuario) && count($tiendasUsuario)>1)<a class="btn btn-outline-primary w-100 mt-2" href="{{ route('tienda.seleccionar') }}">Cambiar de tienda</a>@endif
  <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf<button class="btn btn-outline-secondary w-100">Cerrar sesión</button></form>
  <small>KobraYa · Desarrollado por Roccocode</small>
</main></body></html>
