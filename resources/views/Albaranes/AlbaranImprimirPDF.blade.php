<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Compra / Factura</title>
  <style>
    /* Base */
    :root{
      --primary:#1e88e5;   /* azul encabezados */
      --ink:#353c4e;       /* texto principal */
      --muted:#7a7f8c;     /* texto secundario */
      --soft:#f3f6fa;      /* fondos suaves */
      --line:#e6e9ef;      /* bordes */
    }
    *{ box-sizing:border-box; }
    html,body{ margin:0; padding:0; }
    body{
      font-family: DejaVu Sans, sans-serif;
      font-size:12px; line-height:1.5; color:var(--ink);
      background:#fff;
    }
    .container{ width: 92%; margin: 20px auto 40px; }

    /* Utilidades */
    .row{ display:flex; flex-wrap:wrap; gap:24px; }
    .col{ flex:1 1 0; min-width:240px; }
    .text-end{ text-align:right; }
    .text-center{ text-align:center; }
    .fw-bold{ font-weight:700; }
    .muted{ color:var(--muted); }
    .mb-0{ margin-bottom:0!important; }
    .mb-1{ margin-bottom:6px!important; }
    .mb-2{ margin-bottom:10px!important; }
    .mb-3{ margin-bottom:16px!important; }
    .mb-4{ margin-bottom:24px!important; }
    .p-2{ padding:10px!important; }
    .rounded{ border-radius:6px; }
    .card{
      background:#fff; border:1px solid var(--line);
      border-radius:6px; overflow:hidden;
    }
    .card-header{
      background:var(--primary); color:#fff; font-weight:700;
      padding:8px 12px; font-size:13px;
    }
    .card-body{ padding:12px; background:#fafbfe; }

    /* Header */
    .header{
      display:flex; align-items:center; justify-content:space-between;
      margin-bottom:28px;
    }
    .brand{ display:flex; align-items:center; gap:12px; }
    .brand img{ height:34px; }
    .doc-title{ font-size:22px; font-weight:800; color:var(--primary); letter-spacing:.3px; }
    .kv{
      display:grid; grid-template-columns:140px 1fr; gap:2px 10px;
      font-size:12px;
    }
    .kv .k{ font-weight:700; color:#000; }
    .kv .v{ color:#6b7280; }

    /* Tabla de items */
    table{ width:100%; border-collapse:collapse; }
    .table{
      border:1px solid var(--line); border-radius:6px; overflow:hidden;
      background:#1e88e5;
    }
    .table thead th{
      background:var(--primary); color:#ffffff; font-weight:700;
      padding:10px 8px; font-size:12px; text-transform:uppercase;
   
    }
    .table tbody td{
      padding:10px 8px; border-top:1px solid var(--line);
      background:#fff;
    }
    .table tbody tr:nth-child(even) td{ background:#f9fbff; }
    .text-right{ text-align:right; }
    .text-center{ text-align:center; }
    .w-30{ width:30%; } .w-15{ width:15%; } .w-10{ width:10%; }

    /* Totales */
    .totals{
      width: 320px; margin-left:auto; border:1px solid var(--line);
      border-radius:6px; background:#fff;
    }
    .totals-row{
      display:flex; justify-content:space-between; padding:10px 12px;
      border-top:1px solid var(--line);
    }
    .totals-row:first-child{ border-top:none; }
    .totals .label{ color:var(--ink); }
    .totals .value{ color:var(--ink); font-weight:600; }
    .totals .grand{
      font-weight:800; background:#f4f7fc; border-top:1px solid var(--line);
    }

    /* Espaciadores */
    .spacer{ height:8px; }
    .section-gap{ height:18px; }

    /* Impresión */
    @media print{
      .container{ width: 95%; margin: 10px auto; }
      .section-gap{ height:12px; }
    }

    .text-left{ text-align:left; }   /* no la tenías */
.two-col{ width:100%; border-collapse:separate; border-spacing:0 0; }
.two-col td{ width:50%; vertical-align:top; padding:0; } /* 50/50 fijo */
.two-col .cell-pad{ padding-right:12px; }                 /* separar columnas */
.two-col td:last-child .cell-pad{ padding-right:0; padding-left:12px; }



/* Cabecera estable para PDF */
.header-table{ width:100%; border-collapse:collapse; margin-bottom:22px; }
.header-table td{ vertical-align:top; padding:0; border:none; }
.header-left{ width:28%; }
.header-center{ width:32%; text-align:center; }
.header-right{ width:40%; }

.brand-inline{ white-space:nowrap; }
.brand-inline img{ height:34px; vertical-align:middle; }
.brand-name{ font-weight:700; margin-left:8px; vertical-align:middle; display:inline-block; }

.doc-title{ font-size:22px; font-weight:800; color:var(--primary); letter-spacing:.3px; margin-top:4px; }

.kv-table{ width:100%; border-collapse:collapse; }
.kv-table td{ padding:2px 0; border:none; font-size:12px; }
.kv-key{ width:140px; font-weight:700; color:#000; }
.kv-val{ color:#6b7280; }



.table table{ width:100%; border-collapse:collapse; table-layout:fixed; }

/* Alineaciones consistentes para header y celdas */
.table th.text-left,  .table td.text-left  { text-align:left; }
.table th.text-right, .table td.text-right { text-align:right; }
.table th.text-center,.table td.text-center{ text-align:center; }
  </style>
</head>
<body>
  <div class="container">

    <!-- CABECERA -->
   <!-- CABECERA (tabla 3 columnas) -->
<table class="header-table">
  <tr>
    <!-- Izquierda: logo + marca -->
    <td class="header-left">
      <div class="brand-inline">
        <img src="{{ \App\Support\MarcaTienda::urlDocumento($albaran->imagen) }}" alt="Logo" style="height:120px;">
        <span class="brand-name">{{$albaran->nombre_tienda}}</span>
      </div>
    </td>

    <!-- Centro: título -->
    <td class="header-center">
      <div class="doc-title">COMP_{{$albaran->id_albaran}}</div>
    </td>

    <!-- Derecha: pares clave/valor -->
    <td class="header-right">
      <table class="kv-table">
        <tr><td class="kv-key">Fecha:</td><td class="kv-val">{{ date('d-m-Y g:i:s A', strtotime($albaran->fecha)) }}</td></tr>
        <tr><td class="kv-key">Número:</td><td class="kv-val">{{$albaran->id_albaran}}</td></tr>
        <tr><td class="kv-key">Estatus Albaran:</td><td class="kv-val">{{$albaran->estatus}}</td></tr>
        <tr><td class="kv-key">Estado de Pago:</td><td class="kv-val">{{$albaran->estado_pago}}</td></tr>
        <tr><td class="kv-key">Metodo de Pago:</td><td class="kv-val">{{$albaran->nombre_metodo}}</td></tr>
      </table>
    </td>
  </tr>
</table>


   <!-- PROVEEDOR / EMPRESA (dos columnas fijas) -->
<table class="two-col mb-4">
  <tr>
    <td>
      <div class="cell-pad">
        <div class="card">
          <div class="card-header">Información del Proveedor</div>
          <div class="card-body">
            <div class="mb-1"><span class="fw-bold">Nombre:</span> <span class="muted">{{$albaran->nombre_proveedor}}</span></div>
            <div class="mb-1"><span class="fw-bold">Teléfono:</span> <span class="muted">{{$albaran->telefono}}</span></div>
            <div class="mb-1"><span class="fw-bold">Dirección:</span> <span class="muted">{{$albaran->direccion}}</span></div>
            <div class="mb-0"><span class="fw-bold">Correo Electrónico:</span> <span class="muted">{{$albaran->correo}}</span></div>
          </div>
        </div>
      </div>
    </td>
    <td>
      <div class="cell-pad">
        <div class="card">
          <div class="card-header">Información de la Tienda</div>
          <div class="card-body">
            <div class="fw-bold mb-1">{{$albaran->nombre_tienda}}</div>
            <div class="mb-1"><span class="fw-bold">Dirección:</span> <span class="muted">{{$albaran->direccion_tienda}}</span></div>
            <div class="mb-1"><span class="fw-bold">Teléfono:</span> <span class="muted">{{$albaran->telefono_tienda}}</span></div>
            <div class="mb-0"><span class="fw-bold">Correo Electrónico:</span> <span class="muted">{{$albaran->correo_tienda}}</span></div>
          </div>
        </div>
      </div>
    </td>
  </tr>
</table>

   
    <!-- TABLA DE PRODUCTOS -->
<div class="table rounded mb-4">
  <table>
    <!-- Anchos fijos por columna (ajústalos si quieres) -->
    <colgroup>
      <col style="width:40%">
      <col style="width:15%">
      <col style="width:15%">
      <col style="width:15%">
      <col style="width:15%">
    </colgroup>

    <thead>
      <tr>
        <th class="text-left">Productos</th>
        <th class="text-right">Costo Unitario</th>
        <th class="text-center">Unidad</th>
        <th class="text-right">Cantidad</th>
        <th class="text-right">Total</th>
      </tr>
    </thead>

    <tbody>
      @foreach ($articulos as $articulo)
      <tr>
        <td class="text-left">{{ $articulo->nombre_articulo }}</td>
        <td class="text-right">{{ $articulo->precio }} €</td>
        <td class="text-center">{{ $articulo->nombre_unidad }}</td>
        <td class="text-right">{{ $articulo->cantidad }} </td>
        <td class="text-right">{{ $articulo->total }} €</td>
      </tr>
      @endforeach
    </tbody>
  </table>
</div>
    <!-- TOTALES -->
    <div class="totals">
      <div class="totals-row"><span class="label">Impuesto del Pedido: </span><span class="value">{{$albaran->impuesto}} €</span></div>
      <div class="totals-row"><span class="label">Descuento: </span><span class="value">{{$albaran->descuento}} €</span></div>
      <div class="totals-row"><span class="label">Envío: </span><span class="value">{{$albaran->envio}} €</span></div>
      <div class="totals-row grand"><span class="label">Total: </span><span class="value"> {{$albaran->total}} €</span></div>
    </div>

  </div>
</body>
</html>
