@extends('layouts.master')

@section('titulo', 'Cargar Articulos')

@section('contenido')
<style>
  .badge-soft-primary {
      background: rgba(59, 130, 246, 0.12);
      color: #2563eb;
      border-radius: 999px;
      font-size: 0.7rem;
      padding: 0.15rem 0.6rem;
      letter-spacing: .04em;
  }

  .upload-dropzone {
      border: 1px dashed #cbd5f5;
      border-radius: 12px;
      background: #f9fbff;
      padding: 2.5rem 1.5rem;
      text-align: center;
      cursor: pointer;
      transition: all .15s ease-in-out;
  }

  .upload-dropzone:hover {
      border-color: #2563eb;
      background: #f3f6ff;
  }

  .upload-dropzone input[type="file"] {
      opacity: 0;
      position: absolute;
      inset: 0;
      cursor: pointer;
  }

  .tag-pill {
      display: inline-flex;
      align-items: center;
      border-radius: 999px;
      font-size: 0.7rem;
      padding: 0.15rem 0.55rem;
      background:#eef2ff;
      color:#4b5563;
      border:1px solid #e5e7eb;
  }

  .section-title-sm {
      font-size: .9rem;
      font-weight: 600;
  }

  .help-text-sm {
      font-size: .8rem;
      color:#6b7280;
  }

  .code-chip {
      display:inline-flex;
      align-items:center;
      border-radius:6px;
      padding:0.25rem 0.55rem;
      font-size: .75rem;
      background:#111827;
      color:#e5e7eb;
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
  }

  .code-chip-light {
      background:#f3f4f6;
      color:#111827;
  }

  .card-soft {
      border-radius: 14px;
      box-shadow: 0 10px 25px rgba(15, 23, 42, .04);
      border:1px solid #e5e7eb;
  }
</style>

@include('mensajes.MsjExitoso')
@include('mensajes.MsjError')
@include('mensajes.MsjAlerta')
@include('mensajes.MsjValidacion')

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:upload-square-bold-duotone" class="icon text-lg text-primary"></iconify-icon>
                Cargar Artículos por Excel
                <span class="badge-soft-primary text-uppercase">Masivo</span>
            </h6>
            <p class="text-muted mb-0 help-text-sm">
                Importa tu catálogo de artículos desde un archivo Excel/CSV. 
                Los nombres de las columnas deben estar en MAYÚSCULAS.
            </p>
        </div>
        <ul class="d-flex align-items-center gap-2 mb-0">
            <li class="fw-medium">
                <a href="{!! route('articulos.index') !!}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Artículos
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Cargar Artículos por Excel</li>
        </ul>
    </div>

    {{-- CARD PRINCIPAL DE CARGA --}}
    <div class="card card-soft mb-24">
        <div class="card-body">
            <div class="mb-3 d-flex justify-content-between align-items-center">
                <span class="section-title-sm">Subir archivo</span>
            </div>
            <p class="help-text-sm mb-0">Escribe los precios y costos del archivo en la moneda base del catálogo: <strong>{{ $monedaCatalogo }}</strong>.</p>

            <hr class="my-3">

            <div class="row g-4 align-items-stretch">
                {{-- Columna izquierda: Ejemplo --}}
                <div class="col-lg-4">
                    <div class="h-100 d-flex flex-column justify-content-between">
                        <div>
                            <p class="section-title-sm mb-2">Ejemplo de Excel</p>
                            <p class="help-text-sm mb-3">
                                Descarga un archivo de ejemplo para ver el formato requerido.
                            </p>
                        </div>

                        <div>
                            {{-- Cambia esta ruta al controlador que genera el ejemplo --}}
                            <a href="#" class="btn btn-primary d-inline-flex align-items-center gap-2">
                                <iconify-icon icon="solar:download-minimalistic-outline" class="icon text-md"></iconify-icon>
                                Descargar ejemplo Excel
                            </a>
                            <p class="help-text-sm mt-2 mb-0">
                                Formato: <span class="code-chip-light">.xlsx</span> o <span class="code-chip-light">.csv</span>
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Columna derecha: Dropzone --}}
                <div class="col-lg-8">
                    {{-- Ajusta action/method/enctype según tu ruta --}}
                    <form action="{{ route('guardararticulosexcell') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="position-relative upload-dropzone mb-2">
                            <input type="file" name="zipfile" accept=".zip" required>
                            <div class="d-flex flex-column align-items-center justify-content-center gap-2">
                                <iconify-icon icon="solar:cloud-upload-outline" class="text-2xl mb-1"></iconify-icon>

                                <p class="mb-0 fw-semibold">Arrastra o selecciona el archivo ZIP</p>

                                <p class="help-text-sm mb-0">
                                    El ZIP debe contener:<br>
                                    - Un archivo <span class="code-chip-light">.csv</span> <br>
                                    - Una carpeta <strong>imagenes/</strong> con las fotos.<br>
                                    La columna <strong>IMG</strong> del CSV debe coincidir con el nombre de cada archivo.
                                </p>
                            </div>
                        </div>

                        <p class="help-text-sm mb-3">
                            Requeridos en el archivo:
                            <span class="tag-pill">NOMBRE</span>
                            <span class="tag-pill">PRECIO</span>
                            <span class="tag-pill">UNIDAD</span>
                            <span class="tag-pill">CATEGORIA</span>
                            <span class="tag-pill">IMG</span>
                        </p>

                        <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
                            <iconify-icon icon="solar:upload-minimalistic-outline" class="icon text-md"></iconify-icon>
                            Subir artículos
                        </button>
                    </form>
                </div>
            </div>

            <hr class="my-4">

            {{-- Formato esperado --}}
            <div class="mt-2">
                <p class="section-title-sm mb-2">Formato esperado del archivo</p>
                <p class="help-text-sm mb-3">
                    Encabezados en mayúsculas, separados por punto y coma (<code>;</code>) si usas CSV.
                </p>

                <div class="border rounded-3 p-3 bg-white">
                    <p class="mb-1 help-text-sm fw-semibold">Ejemplo de encabezados:</p>
                    <div class="code-chip w-100 justify-content-start">
                        NOMBRE;UNIDAD;PRECIO;CATEGORIA;STOCK;ACTIVO;IMG;PRECIO_MAYORISTA
                    </div>
                </div>
            </div>
        </div>
    </div>

   
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/lib/datatables.override.js') }}"></script>
<script src="{{ asset('assets/js/lib/file-upload.js') }}"></script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const dt = new DataTable('#dataTable', {
      columnDefs: [
        { targets: -1, orderable: false, searchable: false }, // Acción
        { targets: 4, visible: false }, // CATEGORIA (oculta)
      ],
      order: [[0,'asc']]
    });

    const COL_ARTICULO = 1;
    const COL_CATEGORIA = 4;

    const btnFiltro   = document.getElementById('btnFiltro');
    const panel       = document.getElementById('panelFiltros');
    const iArt        = document.getElementById('fart');
    const iCat        = document.getElementById('fcat');

    const aplicar = () => {
      if (iArt) dt.column(COL_ARTICULO).search(iArt.value || '');
      if (iCat && iCat.value !== 'TODOS') {
        dt.column(COL_CATEGORIA).search(iCat.value || '');
      } else {
        dt.column(COL_CATEGORIA).search('');
      }
      dt.draw();
    };

    const limpiar = () => {
      if (iArt) iArt.value = '';
      if (iCat) iCat.value = 'TODOS';
      dt.columns([COL_ARTICULO, COL_CATEGORIA]).search('');
      dt.draw();
    };

    if (btnFiltro && panel) {
      btnFiltro.addEventListener('click', () => {
        panel.classList.toggle('d-none');
      });
    }

    document.getElementById('btnAplicarFiltros')?.addEventListener('click', aplicar);
    document.getElementById('btnLimpiarFiltros')?.addEventListener('click', limpiar);

    [iArt, iCat].forEach(inp => {
      inp?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') aplicar();
      });
    });

    iCat?.addEventListener('change', aplicar);
  });
</script>

<script>
  // filas clickeables
  $('#dataTable tbody').on('click', 'tr', function(event) {
      if ($(event.target).closest('a').length === 0) {
          window.location.href = $(this).data('url');
      }
  });
</script>
@endsection
