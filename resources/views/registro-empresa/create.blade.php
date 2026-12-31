<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear empresa · KobraYa</title>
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
            <div><span class="rocco-eyebrow">NUEVA EMPRESA</span><h2 class="mb-8">Empiece a gestionar su negocio</h2><p class="mb-0">Cree la cuenta administrativa y configure los datos básicos de su empresa.</p></div>
        </div>
        @if ($errors->any())<div class="alert alert-danger radius-12">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('registro-empresa.store') }}" class="card border-0 shadow-sm">@csrf
            <div class="card-body p-32">
                <div class="mb-32"><x-tipo-negocio /></div>
                <h6 class="mb-16">Cuenta del administrador</h6>
                <div class="row g-3 mb-32">
                    <div class="col-md-6"><label class="form-label">Nombre completo</label><input class="form-control" name="nombre_usuario" value="{{ old('nombre_usuario') }}" required></div>
                    <div class="col-md-6"><label class="form-label">Correo de acceso</label><input type="email" class="form-control" name="email_usuario" value="{{ old('email_usuario') }}" required></div>
                    <div class="col-md-6"><label class="form-label">Contraseña</label><input type="password" class="form-control" name="password" minlength="8" required></div>
                    <div class="col-md-6"><label class="form-label">Confirmar contraseña</label><input type="password" class="form-control" name="password_confirmation" minlength="8" required></div>
                </div>
                <h6 class="mb-16">Datos de la empresa</h6>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Nombre comercial</label><input class="form-control" name="nombre_empresa" value="{{ old('nombre_empresa') }}" required></div>
                    <div class="col-md-6"><label class="form-label">Razón social</label><input class="form-control" name="razon_social" value="{{ old('razon_social') }}" required></div>
                    <div class="col-md-4"><label class="form-label">RIF</label><input class="form-control" name="rif" value="{{ old('rif') }}" placeholder="J-00000000-0" required></div>
                    <div class="col-md-8"><label class="form-label" for="nombre_tienda">Primera sucursal</label><input class="form-control" id="nombre_tienda" name="nombre_tienda" value="{{ old('nombre_tienda', 'Sede principal') }}" required aria-describedby="ayuda-sucursal"><small class="text-muted" id="ayuda-sucursal">La sede tendrá su propio almacén y caja. Después podrás agregar otras desde Organización.</small></div>
                    <div class="col-12"><label class="form-label">Dirección fiscal</label><input class="form-control" name="direccion" value="{{ old('direccion') }}" required></div>
                    <div class="col-md-4"><label class="form-label">Ciudad</label><input class="form-control" name="ciudad" value="{{ old('ciudad') }}" required></div>
                    <div class="col-md-4"><label class="form-label">Estado</label><input class="form-control" name="estado" value="{{ old('estado') }}" required></div>
                    <div class="col-md-4"><label class="form-label">Código postal</label><input class="form-control" name="codigo_postal" value="{{ old('codigo_postal') }}"></div>
                    <div class="col-md-6"><label class="form-label">Teléfono</label><input class="form-control" name="telefono" value="{{ old('telefono') }}" required></div>
                    <div class="col-md-6"><label class="form-label">Correo administrativo</label><input type="email" class="form-control" name="correo" value="{{ old('correo') }}"></div>
                </div>
                <div class="mt-4"><x-modalidad-compras /></div>
            </div>
            <div class="card-footer bg-white border-0 px-32 pb-32 d-flex flex-wrap justify-content-between gap-2"><a href="{{ route('login') }}" class="btn btn-light">Ya tengo una cuenta</a><button class="btn btn-primary px-24">Crear empresa <i class="ri-arrow-right-line ms-1"></i></button></div>
        </form>
    </div>
</main>
@include('layouts.selects-scripts')
</body>
</html>
