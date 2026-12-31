<!DOCTYPE html>
<html lang="es" data-theme="light" class="rocco-auth-root">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>{{ config('app.name') }} - Iniciar sesión</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/roccocode-brand.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/remixicon.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/lib/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/roccocode-theme.css') }}?v={{ filemtime(public_path('assets/css/roccocode-theme.css')) }}">
</head>
<body class="rocco-auth-page">
    <main class="rocco-auth row g-0">
        <section class="rocco-auth__brand col-lg-7 d-none d-lg-flex flex-column align-items-center justify-content-center">
            <img src="{{ asset('assets/images/roccocode-brand.png') }}" class="rocco-auth__logo" alt="Roccocode, tecnología, desarrollo e innovación">

            <div class="rocco-auth__brand-copy text-center mt-24">
                <span class="rocco-auth__feature mb-16">
                    <iconify-icon icon="solar:shield-check-outline"></iconify-icon>
                    Plataforma administrativa segura
                </span>
                <h1>Control inteligente para hacer crecer tu negocio.</h1>
                <p class="mt-16 mb-24">
                    Ventas, compras, inventario y finanzas en una experiencia creada para la gestión empresarial venezolana.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <span class="rocco-auth__feature"><iconify-icon icon="solar:document-text-outline"></iconify-icon> Facturación venezolana</span>
                    <span class="rocco-auth__feature"><iconify-icon icon="solar:box-outline"></iconify-icon> Inventario</span>
                    <span class="rocco-auth__feature"><iconify-icon icon="solar:wallet-money-outline"></iconify-icon> Caja y tesorería</span>
                </div>
            </div>
        </section>

        <section class="rocco-auth__form-side col-lg-5 col-12">
            <div class="rocco-login-card">
                <div class="d-flex align-items-center gap-3 mb-32">
                    <img src="{{ asset('assets/images/roccocode-brand.png') }}" class="rocco-login-card__mini-logo" alt="Logo de Roccocode">
                    <div>
                        <span class="text-sm text-secondary-light">Bienvenido a</span>
                        <h4 class="mb-0">Rocco<span class="rocco-gradient-text">code</span></h4>
                    </div>
                </div>

                <div class="mb-28">
                    <h5 class="mb-8">Inicia sesión</h5>
                    <p class="text-secondary-light mb-0">Ingresa tus datos para acceder al sistema.</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger radius-12 mb-20" role="alert">
                        <div class="d-flex align-items-start gap-2">
                            <iconify-icon icon="solar:danger-circle-outline" class="text-xl mt-1"></iconify-icon>
                            <div>
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger radius-12 mb-20" role="alert">{{ session('error') }}</div>
                @endif
                @if (session('success'))
                    <div class="alert alert-success radius-12 mb-20" role="status">{{ session('success') }}</div>
                @endif
                @if (session('registro_correo_error'))
                    <div class="alert alert-warning radius-12 mb-20" role="status">{{ session('registro_correo_error') }}</div>
                @endif

                <form method="POST" action="{{ route('auth.store') }}">
                    @csrf
                    <label for="email" class="form-label fw-semibold text-sm">Correo electrónico</label>
                    <div class="icon-field mb-20">
                        <span class="icon top-50 translate-middle-y"><iconify-icon icon="mage:email"></iconify-icon></span>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control h-56-px radius-12" placeholder="nombre@empresa.com" autocomplete="email" required autofocus>
                    </div>

                    <label for="password" class="form-label fw-semibold text-sm">Contraseña</label>
                    <div class="position-relative mb-24">
                        <div class="icon-field">
                            <span class="icon top-50 translate-middle-y"><iconify-icon icon="solar:lock-password-outline"></iconify-icon></span>
                            <input type="password" name="password" id="password" class="form-control h-56-px radius-12" placeholder="Ingresa tu contraseña" autocomplete="current-password" required>
                        </div>
                        <button type="button" class="toggle-password border-0 bg-transparent cursor-pointer position-absolute end-0 top-50 translate-middle-y me-16 text-secondary-light" data-toggle="#password" aria-label="Mostrar u ocultar contraseña">
                            <i class="ri-eye-line"></i>
                        </button>
                    </div>

                    <button type="submit" class="btn btn-primary text-sm px-16 py-16 w-100 radius-12">
                        Acceder al sistema <i class="ri-arrow-right-line ms-1"></i>
                    </button>
                </form>

                <div class="text-center mt-16">
                    <a href="{{ route('registro-empresa.create') }}" class="text-sm fw-semibold text-primary-600">Crear una cuenta para mi empresa</a>
                </div>
                @if(config('roccocode.website_url'))
                    <div class="text-center mt-12"><a href="{{ config('roccocode.website_url') }}" target="_blank" rel="noopener" class="text-sm text-secondary-light">Conocer Roccocode ↗</a></div>
                @endif

                <div class="rocco-login-security">
                    <iconify-icon icon="solar:shield-keyhole-outline"></iconify-icon>
                    Acceso protegido · Roccocode {{ now()->year }}
                </div>
            </div>
        </section>
    </main>

    <script src="{{ asset('assets/js/lib/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/lib/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/lib/iconify-icon.min.js') }}"></script>
    <script>
        $('.toggle-password').on('click', function () {
            const input = $($(this).data('toggle'));
            const icon = $(this).find('i');
            const isPassword = input.attr('type') === 'password';

            input.attr('type', isPassword ? 'text' : 'password');
            icon.toggleClass('ri-eye-line ri-eye-off-line');
        });
    </script>
</body>
</html>
