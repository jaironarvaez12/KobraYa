<!-- meta tags and other links -->
<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
  
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{config('app.name')}} - @yield('titulo') </title>
 <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}" sizes="16x16">

<!-- remix icon font css  -->
<link rel="stylesheet" href="{{ asset('assets/css/remixicon.css') }}">
<!-- BootStrap css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/bootstrap.min.css') }}">
<!-- Apex Chart css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/apexcharts.css') }}">
<!-- Data Table css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/dataTables.min.css') }}">
<!-- Text Editor css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/editor-katex.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/lib/editor.atom-one-dark.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/lib/editor.quill.snow.css') }}">
<!-- Date picker css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/flatpickr.min.css') }}">
<!-- Calendar css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/full-calendar.css') }}">
<!-- Vector Map css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/jquery-jvectormap-2.0.5.css') }}">
<!-- Popup css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/magnific-popup.css') }}">
<!-- Slick Slider css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/slick.css') }}">
<!-- prism css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/prism.css') }}">
<!-- file upload css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/file-upload.css') }}">
<!-- audioplayer css -->
<link rel="stylesheet" href="{{ asset('assets/css/lib/audioplayer.css') }}">
<!-- main css -->
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">


<style>
  /* ====== NAVBAR POS ====== */
  .pos-navbar { background: #e8f1f8; border-radius: 12px; padding: 10px 14px; }
  .pos-search {
    background: #fff; border: 1px solid #dbe7f3; border-radius: 26px;
    height: 48px; padding: 0 16px 0 42px; width: 100%;
  }
  .pos-search + .icon { left: 14px; top: 50%; transform: translateY(-50%); position: absolute; opacity:.7; }
  .pos-action-icon {
    width: 38px; height: 38px; border-radius: 50%;
    background: #ffa96722; border: 1px solid #ffa96766;
    display:flex; align-items:center; justify-content:center;
    transition: .2s ease;
  }
  .pos-action-icon:hover { background:#ffa96733; transform: translateY(-1px); }
  .pos-badge { background:#ff7f2a; color:#fff; border-radius: 16px; padding: 2px 8px; font-size:12px; }

  /* ====== LAYOUT POS (dos columnas) ====== */
  .pos-wrapper { display: grid; grid-template-columns: 480px 1fr; gap: 16px; }
  @media (max-width: 1200px){ .pos-wrapper { grid-template-columns: 1fr; } }

  .pos-card {
    background:#f0f6fb; border:1px solid #dbe7f3; border-radius:12px; padding:12px;
  }
  .pos-panel {
    background:#fff; border:1px solid #dfe9f4; border-radius:12px; overflow:hidden;
  }
  .pos-panel .pos-panel__head { padding:10px 12px; border-bottom:1px solid #eef3f9; background:#f7fbff; }
  .pos-panel .pos-panel__body { padding:8px 12px; }

  /* ====== TABLA DEL CARRITO ====== */
  .pos-table thead th {
    font-weight:600; color:#637181; background:#f7fbff; border-bottom:1px solid #e7eff7;
  }
  .pos-table td { vertical-align: middle; }
  .pos-empty { color:#7f8b99; text-align:center; padding:18px 0; }

  /* ====== TAGS (todas las categorías / marcas) ====== */
  .filter-chip {
    background:#ffe8d8; color:#ff7f2a; border:1px solid #ffd2b3;
    padding:6px 12px; border-radius:16px; font-weight:600; font-size:13px;
  }

  /* ====== GRID DE PRODUCTOS ====== */
  .product-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap:12px; }
  .product-card {
    background:#fff; border:1px solid #e7eff7; border-radius:12px; padding:12px;
    transition:.2s ease; position:relative;
  }
  .product-card:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0,0,0,.06); }
  .product-thumb {
    width:100%; height:120px; border:2px dashed #e7eff7; border-radius:10px;
    display:flex; align-items:center; justify-content:center; background:#fafcfe;
    color:#a0b4c5; font-size:12px;
  }
  .product-price { position:absolute; left:10px; top:10px; }
  .product-stock { position:absolute; right:10px; top:10px; background:#e6f1ff; color:#1677ff; border-radius:12px; padding:2px 8px; font-size:12px; }
  .product-title { font-weight:700; color:#2a3b4c; margin-top:8px; line-height:1.2; }
  .product-sku { font-size:12px; color:#7f8b99; }

  /* ====== PIE DEL CARRITO (totales y botones) ====== */
  .pos-total { font-size:20px; font-weight:800; color:#2a3b4c; }
  .btn-soft-orange {
    background:#ffe8d8; border:1px solid #ffd2b3; color:#cf640f; border-radius:10px;
  }
  .btn-soft-green {
    background:#d9f5e8; border:1px solid #b9ebd4; color:#0f8a5d; border-radius:10px;
  }


  .pos-full {
  /* quita el “marco” del layout */
  padding: 0 !important;
  margin: 0 !important;
  max-width: 100% !important;
  width: 100vw !important;
}

.pos-full .container,
.pos-full .container-fluid,
.pos-full .dashboard-main-body {
  max-width: 100% !important;
  padding-left: 0 !important;
  padding-right: 0 !important;
  margin: 0 !important;
}

/* Header POS pegado a los bordes */
.pos-full .pos-navbar {
  border-radius: 0;          /* sin esquinas redondeadas */
  padding: 12px 16px;        /* respira un poco */
}

/* El lienzo principal del POS a toda la pantalla */
.pos-full .pos-wrapper {
  /* ocupa el ancho completo y un poco de padding lateral suave */
  padding: 12px 16px;
}

/* Quitar aspecto de “tarjeta” a las dos columnas del POS */
.pos-full .pos-card {
  background: transparent;
  border: 0;
  border-radius: 0;
  padding: 0;
}

/* Mantén los paneles internos con un borde suave (si quieres todo plano, quita estas reglas) */
.pos-full .pos-panel {
  background: #fff;
  border: 1px solid #e7eff7;
  border-radius: 12px;
}

/* Si tu theme mete un wrapper con padding alrededor del main */
.pos-full .dashboard-main {
  padding: 0 !important;
}

/* En pantallas grandes, reduce un pelín el gap para que se vea más fluido */
@media (min-width: 1400px) {
  .pos-full .pos-wrapper { gap: 20px; }
}
</style>
</head>

<body>

  <!-- Theme Customization Structure Start -->
<!-- <div class="theme-customization"> -->
<div class="body-overlay"></div>

<button type="button"
    class="theme-customization__button w-48-px h-48-px bg-primary-600 text-white rounded-circle d-flex justify-content-center align-items-center position-fixed end-0 bottom-0 mb-40 me-40 text-2xxl bg-hover-primary-700">
    <i class="ri-settings-3-line animate-spin"></i>
</button>
<!-- </div> -->
<div class="theme-customization-sidebar w-100 bg-base h-100vh overflow-y-auto position-fixed end-0 top-0 shadow-lg">
    <div class="d-flex align-items-center gap-3 py-16 px-24 justify-content-between border-bottom">
        <div>
            <h6 class="text-sm dark:text-white">Ajustes del Tema</h6>
            
        </div>
        <button data-slot="button"
            class="theme-customization-sidebar__close text-neutral-900 bg-transparent text-hover-primary-600 d-flex text-xl">
            <i class="ri-close-fill"></i>
        </button>
    </div>

    <div class="d-flex flex-column gap-48 p-24 overflow-y-auto flex-grow-1">

        <div class="theme-setting-item">
            <h6 class="fw-medium text-primary-light text-md mb-3">Color del Tema</h6>
            <div class="d-grid grid-cols-3 gap-3 dark-light-mode">
                <button type="button"
                    class="theme-btn theme-setting-item__btn d-flex align-items-center justify-content-center h-64-px rounded-3 text-xl active"
                    data-theme="light">
                    <i class="ri-sun-line"></i>
                </button>
                <button type="button"
                    class="theme-btn theme-setting-item__btn d-flex align-items-center justify-content-center h-64-px rounded-3 text-xl"
                    data-theme="dark">
                    <i class="ri-moon-line"></i>
                </button>
                <button type="button"
                    class="theme-btn theme-setting-item__btn d-flex align-items-center justify-content-center h-64-px rounded-3 text-xl"
                    data-theme="system">
                    <i class="ri-computer-line"></i>
                </button>
            </div>
        </div>

        <div class="theme-setting-item">
            <h6 class="fw-medium text-primary-light text-md mb-3">Posicion del Menu</h6>
            <div class="d-grid grid-cols-2 gap-3">
                <button type="button"
                    class="theme-setting-item__btn ltr-mode-btn d-flex align-items-center justify-content-center gap-2 h-56-px rounded-3 text-xl">
                    <div><i class="ri-align-item-left-line"></i></div>
                    <h6 class="text-sm font-medium mb-0">Izquierda</h6>
                </button>

                <button type="button"
                    class="theme-setting-item__btn rtl-mode-btn d-flex align-items-center justify-content-center gap-2 h-56-px rounded-3 text-xl">
                    <h6 class="text-sm font-medium mb-0">Derecha</h6>
                    <div><i class="ri-align-item-right-line"></i></div>
                </button>
            </div>
        </div>

        <div class="theme-setting-item">
            <h6 class="fw-medium text-primary-light text-md mb-3">Colores</h6>
            <div class="d-grid grid-cols-3 gap-3">
                <button type="button"
                    class="color-picker-btn d-flex flex-column justify-content-center align-items-center"
                    data-color="blue">
                    <span class="color-picker-btn__box h-40-px w-100 rounded-3"
                        style="background-color: #2563eb;"></span>
                    <span class="fw-medium mt-1" style="color: #2563eb;">Azul</span>
                </button>
                <button type="button"
                    class="color-picker-btn d-flex flex-column justify-content-center align-items-center"
                    data-color="red">
                    <span class="color-picker-btn__box h-40-px w-100 rounded-3"
                        style="background-color: #dc2626;"></span>
                    <span class="fw-medium mt-1" style="color: #dc2626;">Rojo</span>
                </button>
                <button type="button"
                    class="color-picker-btn d-flex flex-column justify-content-center align-items-center"
                    data-color="green">
                    <span class="color-picker-btn__box h-40-px w-100 rounded-3"
                        style="background-color: #16a34a;"></span>
                    <span class="fw-medium mt-1" style="color: #16a34a;">Verde</span>
                </button>
                <button type="button"
                    class="color-picker-btn d-flex flex-column justify-content-center align-items-center"
                    data-color="yellow">
                    <span class="color-picker-btn__box h-40-px w-100 rounded-3"
                        style="background-color: #ff9f29;"></span>
                    <span class="fw-medium mt-1" style="color: #ff9f29;">Amarrillo</span>
                </button>
                <button type="button"
                    class="color-picker-btn d-flex flex-column justify-content-center align-items-center"
                    data-color="cyan">
                    <span class="color-picker-btn__box h-40-px w-100 rounded-3"
                        style="background-color: #00b8f2;"></span>
                    <span class="fw-medium mt-1" style="color: #00b8f2;">Cyan</span>
                </button>
                <button type="button"
                    class="color-picker-btn d-flex flex-column justify-content-center align-items-center"
                    data-color="violet">
                    <span class="color-picker-btn__box h-40-px w-100 rounded-3"
                        style="background-color: #7c3aed;"></span>
                    <span class="fw-medium mt-1" style="color: #7c3aed;">Violeta</span>
                </button>
            </div>
        </div>

    </div>
</div>
 {{-- @include('menus.menulat') --}}

<main class="dashboard-main pos-full">

 <div class="navbar-header pos-navbar w-100">
  <div class="row g-2 align-items-center">
    <!-- Col izquierda: selector cliente, almacén, etc (usa tus dropdowns si los tienes) -->
    <div class="col-auto d-flex align-items-center gap-2">
      {{-- Ejemplos de selects "pill" como en la imagen --}}
      <div class="dropdown">
        <button class="btn btn-white border rounded-3 d-flex align-items-center gap-2 px-3">
          <i class="ri-user-line"></i> Cliente principal <i class="ri-arrow-down-s-line ms-1"></i>
        </button>
      </div>
      <div class="dropdown">
        <button class="btn btn-white border rounded-3 d-flex align-items-center gap-2 px-3">
          <i class="ri-store-2-line"></i> Deposito principal <i class="ri-arrow-down-s-line ms-1"></i>
        </button>
      </div>
    </div>

    <!-- Búsqueda central -->
    <div class="col">
      <div class="position-relative">
        <input class="pos-search" type="text" placeholder="Buscar productos, categorías o marcas...">
        <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
      </div>
    </div>

    <!-- Acciones a la derecha (círculos naranjas) -->
    <div class="col-auto d-flex align-items-center gap-2">
      <a href="{!! route('permisos.create') !!}" class="btn btn-primary d-flex align-items-center gap-2">
        <i class="ri-shopping-bag-3-line"></i> Punto de Venta
      </a>

      <button type="button" class="pos-action-icon"><i class="ri-computer-line"></i></button>
      <button type="button" class="pos-action-icon position-relative">
        <i class="ri-list-check-2"></i>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">0</span>
      </button>
      <button type="button" class="pos-action-icon"><i class="ri-filter-3-line"></i></button>
      <button type="button" class="pos-action-icon"><i class="ri-lock-line"></i></button>
      <button type="button" class="pos-action-icon"><i class="ri-calculator-line"></i></button>
      <button type="button" class="pos-action-icon"><i class="ri-dashboard-2-line"></i></button>

      <!-- Perfil -->
      <div class="dropdown">
        <button class="pos-action-icon p-0 overflow-hidden" data-bs-toggle="dropdown">
          <img src="{{ asset('assets/images/user.png') }}" class="rounded-circle" style="width:38px;height:38px;object-fit:cover">
        </button>
        <div class="dropdown-menu dropdown-menu-end p-3" style="min-width: 220px;">
          <div class="d-flex align-items-center gap-2 mb-2">
            <img src="{{ asset('assets/images/user.png') }}" class="rounded-circle" style="width:36px;height:36px;object-fit:cover">
            <div>
              <div class="fw-semibold">{{ Auth::user()->name }}</div>
              <small class="text-muted">{{ Auth::user()->email ?? '' }}</small>
            </div>
          </div>
          <a class="dropdown-item" href="#"><i class="ri-user-line me-2"></i> Mi usuario</a>
          <form action="{{ route('logout') }}" method="POST" class="mt-1">
            @csrf
            <button class="dropdown-item text-danger" type="submit">
              <i class="ri-shut-down-line me-2"></i> Cerrar sesión
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

  
 
<div class="pos-wrapper mt-2">
  <!-- IZQUIERDA: Carrito / Tabla -->
  <section class="pos-card">
    <div class="pos-panel">
      <div class="pos-panel__head d-flex align-items-center">
        <div class="fw-semibold me-auto">PRODUCTO</div>
        <div class="fw-semibold" style="width:120px">CANTIDAD</div>
        <div class="fw-semibold" style="width:120px">PRECIO</div>
        <div class="fw-semibold" style="width:140px">SUB TOTAL</div>
      </div>
      <div class="pos-panel__body">
        <table class="table mb-0 pos-table">
          <tbody>
            {{-- Si no hay items --}}
            <tr><td colspan="4" class="pos-empty">No hay datos disponibles</td></tr>

            {{-- Ejemplo de fila (borra si usas loop) --}}
            {{-- 
            <tr>
              <td>Producto X</td>
              <td style="width:120px"><input type="number" class="form-control form-control-sm" value="1"></td>
              <td style="width:120px">{{ config('roccocode.currency_symbol') }} 10.00</td>
              <td style="width:140px">{{ config('roccocode.currency_symbol') }} 10.00</td>
            </tr>
            --}}
          </tbody>
        </table>
      </div>
    </div>

    <!-- Panel de totales y acciones -->
    <div class="row g-2 mt-2">
      <div class="col-6">
        <div class="pos-panel">
          <div class="pos-panel__body">
            <div class="mb-2">
              <label class="form-label mb-1">Impuesto</label>
              <div class="input-group input-group-sm">
                <input type="number" class="form-control" value="0">
                <span class="input-group-text">%</span>
              </div>
            </div>
            <div class="mb-2">
              <label class="form-label mb-1">Descuento</label>
              <div class="d-flex align-items-center gap-3">
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="tipo_desc" id="desc_fij" value="fijo">
                  <label class="form-check-label" for="desc_fij">Fijado</label>
                </div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="tipo_desc" id="desc_pct" value="porcentaje" checked>
                  <label class="form-check-label" for="desc_pct">Porcentaje</label>
                </div>
              </div>
              <div class="input-group input-group-sm mt-1">
                <input type="number" class="form-control" value="10">
                <span class="input-group-text">%</span>
              </div>
            </div>
            <div class="mb-2">
              <label class="form-label mb-1">Envío</label>
              <div class="input-group input-group-sm">
                <input type="number" class="form-control" value="0">
                <span class="input-group-text">{{ config('roccocode.currency_symbol') }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-6">
        <div class="pos-panel">
          <div class="pos-panel__body">
            <div class="mb-1 text-muted">Cantidad total : 0</div>
            <div class="mb-1 text-muted">Subcontrol : {{ config('roccocode.currency_symbol') }} 0.00</div>
            <div class="pos-total mt-1">Total: {{ config('roccocode.currency_symbol') }} 0.00</div>
          </div>
        </div>
      </div>

      <div class="col-12 d-flex gap-2 mt-2">
        <button class="btn btn-soft-orange flex-fill"><i class="ri-hand-heart-line me-1"></i> Sostener</button>
        <button class="btn btn-soft-orange flex-fill"><i class="ri-refresh-line me-1"></i> Reiniciar</button>
        <button class="btn btn-soft-green flex-fill"><i class="ri-cash-line me-1"></i> Pagar ahora</button>
      </div>
    </div>
  </section>

  <!-- DERECHA: Filtros / Productos -->
  <section class="pos-card">
    <!-- Chips (categorías / marcas) -->
    <div class="d-flex flex-wrap gap-2 mb-2">
      <button class="filter-chip">Todas las categorías</button>
      <button class="filter-chip">Todas las marcas</button>
    </div>

    <!-- Grid de productos -->
    <div class="product-grid">
      {{-- LOOP de productos --}}
      {{-- @foreach ($productos as $p) --}}
      <article class="product-card">
        <span class="product-price pos-badge">{{ config('roccocode.currency_symbol') }} 12.90</span>
        <span class="product-stock">94 piece</span>
        <div class="product-thumb">NO IMAGE</div>
        <div class="product-title">Cable USB-C 1m (DEMO 6)1</div>
        <div class="product-sku">DEMO-CAB-USB-C-1</div>
      </article>

      <article class="product-card">
        <span class="product-price pos-badge">{{ config('roccocode.currency_symbol') }} 11.00</span>
        <span class="product-stock">2 piece</span>
        <div class="product-thumb">NO IMAGE</div>
        <div class="product-title">fg</div>
        <div class="product-sku">JTHXPM878</div>
      </article>
      {{-- @endforeach --}}
    </div>
  </section>
</div>

</main>
  
 <!-- jQuery library js -->
<script src="{{ asset('assets/js/lib/jquery-3.7.1.min.js') }}"></script>
<!-- Bootstrap js -->
<script src="{{ asset('assets/js/lib/bootstrap.bundle.min.js') }}"></script>
<!-- Apex Chart js -->
<script src="{{ asset('assets/js/lib/apexcharts.min.js') }}"></script>
<!-- Data Table js -->
<script src="{{ asset('assets/js/lib/dataTables.min.js') }}"></script>
<!-- Iconify Font js -->
<script src="{{ asset('assets/js/lib/iconify-icon.min.js') }}"></script>
<!-- jQuery UI js -->
<script src="{{ asset('assets/js/lib/jquery-ui.min.js') }}"></script>
<!-- Vector Map js -->
<script src="{{ asset('assets/js/lib/jquery-jvectormap-2.0.5.min.js') }}"></script>
<script src="{{ asset('assets/js/lib/jquery-jvectormap-world-mill-en.js') }}"></script>
<!-- Popup js -->
<script src="{{ asset('assets/js/lib/magnifc-popup.min.js') }}"></script>
<!-- Slick Slider js -->
<script src="{{ asset('assets/js/lib/slick.min.js') }}"></script>
<!-- prism js -->
<script src="{{ asset('assets/js/lib/prism.js') }}"></script>
<!-- file upload js -->
<script src="{{ asset('assets/js/lib/file-upload.js') }}"></script>
<!-- audioplayer -->
<script src="{{ asset('assets/js/lib/audioplayer.js') }}"></script>

<!-- main js -->
<script src="{{ asset('assets/js/app.js') }}"></script>

<script src="{{ asset('assets/js/homeOneChart.js') }}"></script>

@yield('scripts')
</body>
</html>
