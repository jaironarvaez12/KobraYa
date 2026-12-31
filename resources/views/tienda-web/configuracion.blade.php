@extends('layouts.master')
@section('titulo', 'Tienda en línea')
@section('contenido')
@php
    $contenidoWeb = $configuracion->contenido ?? [];
    $portadaUrl = $configuracion->portada_imagen
        ? (str_starts_with($configuracion->portada_imagen, 'tenant-storefront/')
            ? route('tienda-publica.marca', [$tienda->slug, 'portada'])
            : asset($configuracion->portada_imagen))
        : null;
@endphp
<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso') @include('mensajes.MsjValidacion')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div><span class="rocco-eyebrow">CANAL DIGITAL</span><h5 class="mb-1">Tienda en línea</h5><p class="text-secondary-light mb-0">Publica tu catálogo y recibe pedidos conectados al inventario.</p></div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary d-inline-flex align-items-center gap-2" href="{{ route('delivery.edit') }}"><i class="ri-truck-line"></i>Delivery y envíos</a>
            <a class="btn btn-primary text-white d-inline-flex align-items-center gap-2" href="{{ route('tienda-publica.inicio', $tienda->slug) }}" target="_blank"><i class="ri-external-link-line"></i>Ver tienda pública</a>
        </div>
    </div>

        <div class="row g-4">
            <form class="col-xl-8" method="POST" enctype="multipart/form-data" action="{{ route('tienda-web.update') }}">@csrf @method('PUT')
                <section class="card h-100"><div class="card-header"><h6 class="mb-1">Contenido y operación</h6><small class="text-secondary-light">Información que verá el cliente y almacén que surtirá los pedidos.</small></div><div class="card-body">
                    <div class="rocco-web-toggle mb-24"><div><strong>Recibir pedidos en línea</strong><span>Al pausarla, el catálogo mostrará un aviso y no permitirá nuevos pedidos.</span></div><div class="form-switch"><input class="form-check-input" type="checkbox" role="switch" name="activa" value="1" @checked(old('activa', $configuracion->activa))></div></div>
                    <div class="rounded-4 border p-3 p-lg-4 mb-24 bg-base">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                            <div><span class="rocco-eyebrow">IDENTIDAD DE LA PÁGINA</span><h6 class="mb-1">Diseño propio para tu negocio</h6><small class="text-secondary-light">La estructura sigue siendo segura y consistente, pero la presentación se adapta a tu marca.</small></div>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('tienda.identidad.edit') }}"><i class="ri-image-edit-line me-1"></i>Logo y color principal</a>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-5"><label class="form-label" for="tema">Estilo visual *</label><select class="form-select" id="tema" name="tema" required>
                                <option value="MODERNO" @selected(old('tema',$configuracion->tema)==='MODERNO')>Moderno · tecnológico y versátil</option>
                                <option value="BOUTIQUE" @selected(old('tema',$configuracion->tema)==='BOUTIQUE')>Boutique · editorial y elegante</option>
                                <option value="DEPORTIVO" @selected(old('tema',$configuracion->tema)==='DEPORTIVO')>Deportivo · dinámico y enérgico</option>
                            </select></div>
                            <div class="col-md-7"><label class="form-label" for="mensaje_superior">Mensaje superior</label><input class="form-control" id="mensaje_superior" name="mensaje_superior" maxlength="160" value="{{ old('mensaje_superior',$configuracion->mensaje_superior) }}" placeholder="Ej. Envíos a toda Venezuela"></div>
                            <div class="col-sm-4"><label class="form-label" for="color_secundario">Color secundario</label><input class="form-control form-control-color w-100" type="color" id="color_secundario" name="color_secundario" value="{{ old('color_secundario',$configuracion->color_secundario ?: '#DDE4B8') }}"></div>
                            <div class="col-sm-4"><label class="form-label" for="color_fondo">Fondo de página</label><input class="form-control form-control-color w-100" type="color" id="color_fondo" name="color_fondo" value="{{ old('color_fondo',$configuracion->color_fondo ?: '#F5F3EA') }}"></div>
                            <div class="col-sm-4"><label class="form-label" for="color_texto">Color de texto</label><input class="form-control form-control-color w-100" type="color" id="color_texto" name="color_texto" value="{{ old('color_texto',$configuracion->color_texto ?: '#171A12') }}"></div>
                            <div class="col-12"><hr class="my-2"><label class="form-label" for="portada">Imagen principal de la tienda</label><input class="form-control" type="file" id="portada" name="portada" accept="image/png,image/jpeg,image/webp"><small class="text-secondary-light">JPG, PNG o WEBP. Recomendado: 1800 × 1200 px. Esta imagen se usa en la portada pública.</small></div>
                            @if($portadaUrl)<div class="col-12"><div class="d-flex flex-wrap align-items-center gap-3 rounded-3 border p-3"><img src="{{ $portadaUrl }}" alt="Portada actual" style="width:160px;height:95px;object-fit:cover;border-radius:12px"><div><strong class="d-block">Portada actual</strong><label class="text-danger text-sm mt-2"><input type="checkbox" name="eliminar_portada" value="1"> Quitar al guardar</label></div></div></div>@endif
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="slug">Dirección corta *</label><div class="input-group"><span class="input-group-text">/tienda/</span><input class="form-control" id="slug" name="slug" value="{{ old('slug',$tienda->slug) }}" required></div><small class="text-secondary-light">Puedes usar esta URL mientras conectas tu dominio.</small></div>
                        <div class="col-md-6"><label class="form-label" for="id_almacen">Almacén de venta web *</label><select class="form-select" id="id_almacen" name="id_almacen" required><option value="">Selecciona un almacén</option>@foreach($almacenes as $almacen)<option value="{{ $almacen->id_almacen }}" @selected(old('id_almacen',$configuracion->id_almacen)==$almacen->id_almacen)>{{ $almacen->nombre_almacen }}</option>@endforeach</select></div>
                        <div class="col-12"><label class="form-label" for="titulo">Título principal</label><input class="form-control" id="titulo" name="titulo" maxlength="160" value="{{ old('titulo',$configuracion->titulo) }}" placeholder="Ej. Todo para entrenar mejor"></div>
                        <div class="col-12"><label class="form-label" for="descripcion">Descripción</label><textarea class="form-control" id="descripcion" name="descripcion" rows="3" maxlength="600" placeholder="Cuenta brevemente qué ofrece tu tienda">{{ old('descripcion',$configuracion->descripcion) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label" for="cta_texto">Texto del botón principal</label><input class="form-control" id="cta_texto" name="cta_texto" maxlength="60" value="{{ old('cta_texto',$configuracion->cta_texto) }}" placeholder="Ej. Descubrir colección"></div>
                        <div class="col-md-6"><label class="form-label" for="whatsapp">WhatsApp de pedidos</label><input class="form-control" id="whatsapp" name="whatsapp" value="{{ old('whatsapp',$configuracion->whatsapp) }}" placeholder="584141234567"></div>
                        <div class="col-md-6"><label class="form-label" for="instagram">Enlace de Instagram</label><input class="form-control" id="instagram" name="instagram" value="{{ old('instagram',$configuracion->instagram) }}" placeholder="https://instagram.com/mitienda"></div>
                        <div class="col-md-4"><label class="form-label" for="moneda">Moneda del catálogo *</label><select class="form-select" id="moneda" name="moneda" required>@forelse($monedas as $moneda)<option value="{{ $moneda->abreviatura_moneda }}" @selected(old('moneda',$configuracion->moneda)===$moneda->abreviatura_moneda)>{{ $moneda->abreviatura_moneda }} · {{ $moneda->nombre_moneda }}</option>@empty<option value="USD">USD</option><option value="VES">VES</option>@endforelse</select></div>
                        <div class="col-md-8 d-none" aria-hidden="true"><label class="form-label">Formas de entrega *</label><div class="d-flex gap-4 rocco-check-row"><label><input type="checkbox" name="metodos_entrega[]" value="RETIRO" @checked(in_array('RETIRO',old('metodos_entrega',$configuracion->entregas())))> Retiro en tienda</label><label><input type="checkbox" name="metodos_entrega[]" value="DELIVERY" @checked(in_array('DELIVERY',old('metodos_entrega',$configuracion->entregas())))> Delivery / envío</label></div></div>
                        <div class="col-md-4"><label class="form-label" for="reserva_minutos">Reserva temporal</label><div class="input-group"><input type="number" min="15" max="1440" class="form-control" id="reserva_minutos" name="reserva_minutos" value="{{ old('reserva_minutos',$configuracion->reserva_minutos) }}" required><span class="input-group-text">min</span></div></div>
                        <div class="col-md-8 d-none" aria-hidden="true"><label class="form-label" for="instrucciones_pago">Instrucciones de pago</label><textarea class="form-control" id="instrucciones_pago" name="instrucciones_pago" rows="3" maxlength="1000">{{ old('instrucciones_pago',$configuracion->instrucciones_pago) }}</textarea></div>
                    </div>

                    <div class="d-none" aria-hidden="true">
                        <div class="mb-3"><span class="rocco-eyebrow">CONTENIDO PÚBLICO</span><h6 class="mb-1">Textos de la página</h6><small class="text-secondary-light">Todo lo escrito aquí aparecerá en la tienda pública. Si dejas un campo vacío se utilizará un texto neutral.</small></div>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="hero_kicker">Etiqueta de portada</label><input class="form-control" id="hero_kicker" name="contenido[hero_kicker]" maxlength="120" value="{{ old('contenido.hero_kicker', data_get($contenidoWeb,'hero_kicker')) }}" placeholder="Ej. Nueva colección 2026"></div>
                            <div class="col-md-6"><label class="form-label" for="catalogo_seccion">Título de productos</label><input class="form-control" id="catalogo_seccion" name="contenido[catalogo_seccion]" maxlength="120" value="{{ old('contenido.catalogo_seccion', data_get($contenidoWeb,'catalogo_seccion')) }}" placeholder="Ej. Lo nuevo en la tienda"></div>
                            <div class="col-md-4"><label class="form-label" for="beneficio_1">Beneficio 1</label><input class="form-control" id="beneficio_1" name="contenido[beneficio_1]" maxlength="120" value="{{ old('contenido.beneficio_1', data_get($contenidoWeb,'beneficio_1')) }}" placeholder="Productos disponibles"></div>
                            <div class="col-md-4"><label class="form-label" for="beneficio_2">Beneficio 2</label><input class="form-control" id="beneficio_2" name="contenido[beneficio_2]" maxlength="120" value="{{ old('contenido.beneficio_2', data_get($contenidoWeb,'beneficio_2')) }}" placeholder="Pedidos sin registro"></div>
                            <div class="col-md-4"><label class="form-label" for="beneficio_3">Beneficio 3</label><input class="form-control" id="beneficio_3" name="contenido[beneficio_3]" maxlength="120" value="{{ old('contenido.beneficio_3', data_get($contenidoWeb,'beneficio_3')) }}" placeholder="Entregas disponibles"></div>
                            <div class="col-md-4"><label class="form-label" for="catalogo_kicker">Etiqueta del catálogo</label><input class="form-control" id="catalogo_kicker" name="contenido[catalogo_kicker]" maxlength="120" value="{{ old('contenido.catalogo_kicker', data_get($contenidoWeb,'catalogo_kicker')) }}" placeholder="Ej. Nuestra tienda"></div>
                            <div class="col-md-8"><label class="form-label" for="catalogo_titulo">Título del catálogo</label><input class="form-control" id="catalogo_titulo" name="contenido[catalogo_titulo]" maxlength="160" value="{{ old('contenido.catalogo_titulo', data_get($contenidoWeb,'catalogo_titulo')) }}" placeholder="Ej. Encuentra tu próximo producto"></div>
                            <div class="col-12"><label class="form-label" for="catalogo_descripcion">Descripción del catálogo</label><textarea class="form-control" id="catalogo_descripcion" name="contenido[catalogo_descripcion]" rows="2" maxlength="600" placeholder="Explica brevemente qué puede encontrar el cliente">{{ old('contenido.catalogo_descripcion', data_get($contenidoWeb,'catalogo_descripcion')) }}</textarea></div>
                            <div class="col-md-4"><label class="form-label" for="manifiesto_kicker">Etiqueta institucional</label><input class="form-control" id="manifiesto_kicker" name="contenido[manifiesto_kicker]" maxlength="120" value="{{ old('contenido.manifiesto_kicker', data_get($contenidoWeb,'manifiesto_kicker')) }}" placeholder="Ej. Nuestra marca"></div>
                            <div class="col-md-8"><label class="form-label" for="manifiesto_titulo">Mensaje institucional</label><input class="form-control" id="manifiesto_titulo" name="contenido[manifiesto_titulo]" maxlength="180" value="{{ old('contenido.manifiesto_titulo', data_get($contenidoWeb,'manifiesto_titulo')) }}" placeholder="Una frase que represente al negocio"></div>
                            <div class="col-12"><label class="form-label" for="manifiesto_descripcion">Descripción institucional</label><textarea class="form-control" id="manifiesto_descripcion" name="contenido[manifiesto_descripcion]" rows="2" maxlength="600">{{ old('contenido.manifiesto_descripcion', data_get($contenidoWeb,'manifiesto_descripcion')) }}</textarea></div>
                            <div class="col-md-6"><label class="form-label" for="pasos_titulo">Título de cómo comprar</label><input class="form-control" id="pasos_titulo" name="contenido[pasos_titulo]" maxlength="160" value="{{ old('contenido.pasos_titulo', data_get($contenidoWeb,'pasos_titulo')) }}" placeholder="Ej. Tu pedido en tres pasos"></div>
                            <div class="col-md-6"><label class="form-label" for="contacto_titulo">Título de contacto</label><input class="form-control" id="contacto_titulo" name="contenido[contacto_titulo]" maxlength="160" value="{{ old('contenido.contacto_titulo', data_get($contenidoWeb,'contacto_titulo')) }}" placeholder="Ej. Estamos para atenderte"></div>
                            <div class="col-12"><label class="form-label" for="pasos_descripcion">Descripción de cómo comprar</label><textarea class="form-control" id="pasos_descripcion" name="contenido[pasos_descripcion]" rows="2" maxlength="600">{{ old('contenido.pasos_descripcion', data_get($contenidoWeb,'pasos_descripcion')) }}</textarea></div>
                            <div class="col-md-6"><label class="form-label" for="contacto_descripcion">Texto de contacto</label><input class="form-control" id="contacto_descripcion" name="contenido[contacto_descripcion]" maxlength="240" value="{{ old('contenido.contacto_descripcion', data_get($contenidoWeb,'contacto_descripcion')) }}" placeholder="Ej. Escríbenos y te ayudamos"></div>
                            <div class="col-md-6"><label class="form-label" for="footer_texto">Texto del pie de página</label><input class="form-control" id="footer_texto" name="contenido[footer_texto]" maxlength="180" value="{{ old('contenido.footer_texto', data_get($contenidoWeb,'footer_texto')) }}" placeholder="Ej. Compra segura y atención directa"></div>
                            <div class="col-12"><hr><h6 class="mb-1">Pasos de compra</h6><small class="text-secondary-light">Explica el proceso exacto que seguirá el cliente.</small></div>
                            @for($paso = 1; $paso <= 3; $paso++)
                                <div class="col-md-4"><label class="form-label" for="paso_{{ $paso }}_titulo">Paso {{ $paso }}</label><input class="form-control mb-2" id="paso_{{ $paso }}_titulo" name="contenido[paso_{{ $paso }}_titulo]" maxlength="100" value="{{ old('contenido.paso_'.$paso.'_titulo', data_get($contenidoWeb,'paso_'.$paso.'_titulo')) }}" placeholder="Título"><textarea class="form-control" name="contenido[paso_{{ $paso }}_descripcion]" rows="3" maxlength="400" placeholder="Descripción">{{ old('contenido.paso_'.$paso.'_descripcion', data_get($contenidoWeb,'paso_'.$paso.'_descripcion')) }}</textarea></div>
                            @endfor
                            <div class="col-12"><hr><h6 class="mb-1">Preguntas frecuentes</h6><small class="text-secondary-light">Puedes adaptar las preguntas al proceso real de tu negocio.</small></div>
                            @for($faq = 1; $faq <= 4; $faq++)
                                <div class="col-md-6"><label class="form-label" for="faq_{{ $faq }}_pregunta">Pregunta {{ $faq }}</label><input class="form-control mb-2" id="faq_{{ $faq }}_pregunta" name="contenido[faq_{{ $faq }}_pregunta]" maxlength="180" value="{{ old('contenido.faq_'.$faq.'_pregunta', data_get($contenidoWeb,'faq_'.$faq.'_pregunta')) }}" placeholder="Pregunta frecuente"><textarea class="form-control" name="contenido[faq_{{ $faq }}_respuesta]" rows="3" maxlength="600" placeholder="Respuesta para el cliente">{{ old('contenido.faq_'.$faq.'_respuesta', data_get($contenidoWeb,'faq_'.$faq.'_respuesta')) }}</textarea></div>
                            @endfor
                        </div>
                    </div>
                </div><div class="card-footer d-flex justify-content-end"><button class="btn btn-primary px-24"><i class="ri-save-line me-1"></i>Guardar configuración</button></div></section>
            </form>
            <div class="col-xl-4">
                <section class="card mb-4"><div class="card-header"><h6 class="mb-1">Productos publicados</h6><small class="text-secondary-light">El catálogo usa productos activos marcados como “Visible en web”.</small></div><div class="card-body"><div class="rocco-web-steps"><span><b>1</b> Crea o edita un producto</span><span><b>2</b> Activa “Visible en web”</span><span><b>3</b> Agrega stock al almacén seleccionado</span></div><a href="{{ route('articulos.index') }}" class="btn btn-outline-primary w-100 mt-3">Gestionar productos</a></div></section>
                <section class="card"><div class="card-header"><h6 class="mb-1">Dominio propio</h6><small class="text-secondary-light">Ej. tienda.tunegocio.com o tunegocio.com</small></div><div class="card-body">
                    <form method="POST" action="{{ route('tienda-web.dominios.store') }}" class="d-flex gap-2">@csrf<input class="form-control" name="dominio" placeholder="tienda.midominio.com" required><button class="btn btn-outline-primary">Agregar</button></form>
                    <div class="rocco-domain-list mt-3">@forelse($dominios as $dominio)<div><span><strong>{{ $dominio->dominio }}</strong><small>{{ $dominio->estado === 'VERIFICADO' ? 'Conectado' : 'Pendiente de DNS y verificación' }}</small></span><form method="POST" action="{{ route('tienda-web.dominios.destroy',$dominio) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light" aria-label="Eliminar dominio"><i class="ri-delete-bin-line"></i></button></form></div>@empty<p class="text-secondary-light text-sm mb-0">Todavía no conectaste un dominio. Tu enlace corto ya está disponible.</p>@endforelse</div>
                    <div class="alert alert-info mt-3 mb-0 text-sm"><strong>Conexión segura:</strong> el dominio solo se activa después de verificar que pertenece a tu empresa.</div>
                </div></section>
            </div>
        </div>

        <section class="d-none" id="zonas-entrega" aria-hidden="true">
            <div class="card-header d-flex flex-wrap align-items-start justify-content-between gap-3">
                <div><span class="rocco-eyebrow">DELIVERY</span><h6 class="mb-1">Zonas y tarifas de entrega</h6><small class="text-secondary-light">El cliente elige su zona y el sistema suma esta tarifa al valor de los productos.</small></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('metodos_pagos.index') }}" class="btn btn-outline-primary"><i class="ri-bank-card-line me-1"></i>Configurar pagos</a>
                    <input type="search" class="form-control" style="width:220px" placeholder="Buscar zona" data-zone-search aria-label="Buscar zona de entrega">
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('tienda-web.zonas.store') }}" class="row g-3 align-items-end rounded-4 border p-3 mb-4 bg-base">@csrf
                    <div class="col-lg-6"><label class="form-label" for="zona_nombre">Nueva zona</label><input class="form-control" id="zona_nombre" name="nombre" maxlength="160" placeholder="Ej. Alta Vista Norte" required></div>
                    <div class="col-sm-5 col-lg-2"><label class="form-label" for="zona_precio">Tarifa ({{ $configuracion->moneda }})</label><input class="form-control" type="number" id="zona_precio" name="precio" min="0" step="0.01" value="0.00" required></div>
                    <div class="col-sm-3 col-lg-1"><label class="form-label" for="zona_orden">Orden</label><input class="form-control" type="number" id="zona_orden" name="orden" min="0" value="0"></div>
                    <div class="col-sm-4 col-lg-1"><label class="form-label d-block">Activa</label><div class="form-switch py-2"><input type="hidden" name="activa" value="0"><input class="form-check-input" type="checkbox" name="activa" value="1" checked></div></div>
                    <div class="col-lg-2"><button class="btn btn-primary w-100"><i class="ri-add-line me-1"></i>Agregar</button></div>
                </form>

                <div class="table-responsive" style="max-height:560px">
                    <table class="table align-middle mb-0">
                        <thead class="sticky-top bg-base"><tr><th>Zona</th><th style="width:170px">Tarifa</th><th style="width:110px">Orden</th><th style="width:100px">Estado</th><th class="text-end" style="width:190px">Acciones</th></tr></thead>
                        <tbody>
                        @forelse($zonasEntrega as $zona)
                            @php($formId = 'zona-'.$zona->id)
                            <tr data-zone-row data-zone-name="{{ Str::lower($zona->nombre) }}">
                                <td><input form="{{ $formId }}" class="form-control" name="nombre" value="{{ $zona->nombre }}" maxlength="160" required></td>
                                <td><div class="input-group"><span class="input-group-text">{{ $configuracion->moneda }}</span><input form="{{ $formId }}" class="form-control" type="number" name="precio" min="0" step="0.01" value="{{ number_format((float)$zona->precio,2,'.','') }}" required></div></td>
                                <td><input form="{{ $formId }}" class="form-control" type="number" name="orden" min="0" value="{{ $zona->orden }}"></td>
                                <td><div class="form-switch"><input form="{{ $formId }}" type="hidden" name="activa" value="0"><input form="{{ $formId }}" class="form-check-input" type="checkbox" name="activa" value="1" @checked($zona->activa)></div></td>
                                <td class="text-end">
                                    <form id="{{ $formId }}" method="POST" action="{{ route('tienda-web.zonas.update',$zona) }}" class="d-inline">@csrf @method('PUT')<button class="btn btn-sm btn-outline-primary" title="Guardar zona"><i class="ri-save-line"></i></button></form>
                                    <form method="POST" action="{{ route('tienda-web.zonas.destroy',$zona) }}" class="d-inline" onsubmit="return confirm('¿Eliminar esta zona de entrega?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Eliminar zona"><i class="ri-delete-bin-line"></i></button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary-light py-5">Todavía no configuraste zonas. Agrega la primera para habilitar el delivery con tarifa.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('[data-zone-search]');
    search?.addEventListener('input', () => {
        const term = search.value.trim().toLocaleLowerCase('es');
        document.querySelectorAll('[data-zone-row]').forEach(row => {
            row.hidden = term !== '' && !row.dataset.zoneName.includes(term);
        });
    });
});
</script>
@endsection
