<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Elegir sucursal · KobraYa</title>
    <link rel="stylesheet" href="{{ asset('assets/css/lib/bootstrap.min.css') }}">
<link rel="icon" href="{{ asset('assets/images/kobraya/simbolo.svg') }}">
<link rel="stylesheet" href="{{ asset('assets/css/kobraya-theme.css') }}?v={{ filemtime(public_path('assets/css/kobraya-theme.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/kobraya-identidad.css') }}?v={{ filemtime(public_path('assets/css/kobraya-identidad.css')) }}">
@include('layouts.selects-estilos')
</head>
<body class="bg-light">
<main class="container py-5" style="max-width: 42rem">
    <header class="kobraya-branch-heading"><x-marca-kobraya :lema="true" /><h1 class="h3">Elige una sucursal</h1></header>
    <p class="text-muted">Selecciona la empresa y la sede donde vas a trabajar.</p>
    @foreach($empresas as $sucursales)
        <section class="card mb-3">
            <h2 class="card-header h6">{{ $sucursales->first()->empresa->nombre }}</h2>
            <div class="list-group list-group-flush">
                @foreach($sucursales as $sucursal)
                    <form method="POST" action="{{ route('cambiar.tienda') }}">
                        @csrf
                        <input type="hidden" name="tienda_id" value="{{ $sucursal->id_tienda }}">
                        <button class="list-group-item list-group-item-action">{{ $sucursal->nombre }} <span class="text-muted">{{ $sucursal->poblacion }}</span></button>
                    </form>
                @endforeach
            </div>
        </section>
    @endforeach
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary">Cerrar sesión</button></form>
</main>
@include('layouts.selects-scripts')
</body>
</html>
