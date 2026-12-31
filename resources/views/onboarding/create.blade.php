<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurar empresa · KobraYa</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/images/kobraya/simbolo.svg') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/remixicon.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/lib/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/kobraya-theme.css') }}?v={{ filemtime(public_path('assets/css/kobraya-theme.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/css/kobraya-identidad.css') }}?v={{ filemtime(public_path('assets/css/kobraya-identidad.css')) }}">
@include('layouts.selects-estilos')
</head>
<body class="rocco-onboarding-page">
    <main class="container py-40">
        <div class="rocco-onboarding-shell mx-auto">
            <div class="rocco-onboarding-heading">
                <x-marca-kobraya :lema="true" />
                <div>
                    <span class="rocco-eyebrow">PRIMEROS PASOS</span>
                    <h2 class="mb-8">Configure su empresa</h2>
                    <p class="mb-0">Estos datos crean la sede, el almacén, la caja y la moneda principal para empezar a trabajar.</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger radius-12">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('onboarding.store') }}" class="card border-0 shadow-sm">
                @csrf
                <div class="card-body p-32">
                    <div class="mb-32"><x-tipo-negocio /></div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nombre comercial</label><input class="form-control" name="nombre_empresa" value="{{ old('nombre_empresa') }}" required></div>
                        <div class="col-md-6"><label class="form-label">Razón social</label><input class="form-control" name="razon_social" value="{{ old('razon_social') }}" required></div>
                        <div class="col-md-4"><label class="form-label">RIF</label><input class="form-control" name="rif" value="{{ old('rif') }}" placeholder="J-00000000-0" required></div>
                        <div class="col-md-8"><label class="form-label" for="nombre_tienda">Primera sucursal</label><input class="form-control" id="nombre_tienda" name="nombre_tienda" value="{{ old('nombre_tienda', 'Sede principal') }}" required aria-describedby="ayuda-sucursal"><small class="text-muted" id="ayuda-sucursal">La sede tendrá su propio almacén y caja. Después podrás agregar otras desde Organización.</small></div>
                        <div class="col-12"><label class="form-label">Dirección fiscal</label><input class="form-control" name="direccion" value="{{ old('direccion') }}" required></div>
                        <div class="col-md-4"><label class="form-label">Ciudad</label><input class="form-control" name="ciudad" value="{{ old('ciudad', 'Caracas') }}" required></div>
                        <div class="col-md-4"><label class="form-label">Estado</label><input class="form-control" name="estado" value="{{ old('estado', 'Distrito Capital') }}" required></div>
                        <div class="col-md-4"><label class="form-label">Código postal</label><input class="form-control" name="codigo_postal" value="{{ old('codigo_postal', '1010') }}"></div>
                        <div class="col-md-6"><label class="form-label">Teléfono</label><input class="form-control" name="telefono" value="{{ old('telefono') }}" required></div>
                        <div class="col-md-6"><label class="form-label">Correo administrativo</label><input type="email" class="form-control" name="correo" value="{{ old('correo', auth()->user()->email) }}"></div>
                    </div>
                    <div class="mt-4"><x-modalidad-compras /></div>
                </div>
                <div class="card-footer bg-white border-0 px-32 pb-32 d-flex justify-content-end">
                    <button class="btn btn-primary px-24 py-12">Crear empresa y comenzar <i class="ri-arrow-right-line ms-1"></i></button>
                </div>
            </form>
        </div>
    </main>
@include('layouts.selects-scripts')
</body>
</html>
