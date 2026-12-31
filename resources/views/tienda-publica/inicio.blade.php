@php
    $tema = strtolower($configuracion->tema ?: 'MODERNO');
    $iniciales = collect(preg_split('/\s+/', trim($tienda->nombre)))->filter()->take(2)->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->implode('');
    $colorSecundario = $configuracion->color_secundario ?: ($tema === 'boutique' ? '#DDE4B8' : '#E8EEFF');
    $colorFondo = $configuracion->color_fondo ?: ($tema === 'boutique' ? '#F5F3EA' : '#F4F7FB');
    $colorTexto = $configuracion->color_texto ?: '#0F172A';
    $logoVisual = $logo;
    $contenidoWeb = $configuracion->contenido ?? [];
    $textoWeb = fn (string $clave, string $predeterminado) => data_get($contenidoWeb, $clave) ?: $predeterminado;
    $portadaVisual = $configuracion->portada_imagen
        ? (str_starts_with($configuracion->portada_imagen, 'tenant-storefront/')
            ? route('tienda-publica.marca', [$tienda->slug, 'portada'])
            : asset($configuracion->portada_imagen))
        : null;
    $partesNombre = collect(preg_split('/\s+/', trim($tienda->nombre)))->filter()->values();
    $soloCatalogo = $soloCatalogo ?? false;
    $urlInicio = $dominioPropio ? url('/') : route('tienda-publica.inicio', $tienda->slug);
    $urlCatalogo = $dominioPropio ? route('tienda-dominio.catalogo') : route('tienda-publica.catalogo', $tienda->slug);
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $tienda->nombre }} | Tienda en línea</title>
    <meta name="description" content="{{ $configuracion->descripcion ?: 'Catálogo y pedidos en línea de '.$tienda->nombre }}">
    @if($tienda->favicon)<link rel="icon" href="{{ str_starts_with($tienda->favicon, 'tenant-branding/') ? route('tienda-publica.marca', [$tienda->slug, 'favicon']) : asset($tienda->favicon) }}">@endif
    <link rel="stylesheet" href="{{ asset('assets/css/storefront.css') }}?v={{ filemtime(public_path('assets/css/storefront.css')) }}">
    <style>[hidden]{display:none!important}</style>
</head>
<body class="theme-{{ $tema }} {{ $soloCatalogo ? 'store-catalog-page' : 'store-home-page' }}" data-store-key="{{ $tienda->slug }}" style="--store-accent: {{ $tienda->color_acento ?: '#3882F6' }}; --store-secondary: {{ $colorSecundario }}; --store-canvas: {{ $colorFondo }}; --store-ink: {{ $colorTexto }}; --accent: {{ $tienda->color_acento ?: '#3882F6' }}; --secondary: {{ $colorSecundario }}; --canvas: {{ $colorFondo }}; --ink: {{ $colorTexto }}; --store-cover-image: {{ $portadaVisual ? "url('".$portadaVisual."')" : 'none' }}">
@if($configuracion->mensaje_superior)<div class="store-announcement">{{ $configuracion->mensaje_superior }}</div>@endif
<header class="store-header">
    <a class="store-brand" href="{{ $urlInicio }}" aria-label="Inicio de {{ $tienda->nombre }}">
        @if($logoVisual)<img src="{{ $logoVisual }}" alt="Logo de {{ $tienda->nombre }}">@else<span class="store-brand__monogram" aria-hidden="true">{{ $iniciales }}</span>@endif
        @if($tema !== 'boutique')<span><strong>{{ $tienda->nombre }}</strong><small>Tienda en línea</small></span>@endif
    </a>
    <nav>
        <a href="{{ $urlInicio }}">Inicio</a>
        @if($tema === 'boutique')<a href="{{ $urlInicio }}#colecciones">Colecciones</a>@endif
        <a href="{{ $urlCatalogo }}">Catálogo</a>
        @if($tema === 'boutique')<a href="{{ $urlInicio }}#como-comprar">Cómo comprar</a>@endif
        <a href="{{ $urlInicio }}#contacto">Contacto</a>
    </nav>
    <button class="cart-button" type="button" data-open-cart aria-label="Abrir carrito">
        <span class="cart-button__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3 4h2l2.1 9.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 7H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="19" r="1.4" fill="currentColor"/><circle cx="18" cy="19" r="1.4" fill="currentColor"/></svg></span><span class="cart-button__label">Mi pedido</span><b data-cart-count>0</b>
    </button>
</header>

<main id="inicio">
    @if(!$soloCatalogo && $tema === 'boutique')
        <section class="active-hero" aria-labelledby="store-hero-title">
            @if($portadaVisual)<img class="active-hero__image" src="{{ $portadaVisual }}" alt="Portada de {{ $tienda->nombre }}">@else<div class="active-hero__image active-hero__image--empty" aria-hidden="true"></div>@endif
            <div class="active-hero__shade"></div>
            <div class="active-hero__content">
                <span class="active-kicker">{{ $textoWeb('hero_kicker', mb_strtoupper($tienda->nombre).' · TIENDA EN LÍNEA') }}</span>
                <h1 id="store-hero-title">{{ $configuracion->titulo ?: 'Descubre nuestra colección.' }}</h1>
                <p>{{ $configuracion->descripcion ?: 'Explora los productos disponibles y arma tu pedido en pocos pasos.' }}</p>
                <div class="hero-actions">
                    <a class="button primary" href="{{ $urlCatalogo }}">{{ $configuracion->cta_texto ?: 'Ver productos' }}</a>
                    <a class="button secondary" href="#colecciones">Explorar categorías</a>
                </div>
            </div>
            <a class="active-hero__scroll" href="#colecciones"><span>Descubre</span><b>↓</b></a>
        </section>
        <section class="active-trust" aria-label="Beneficios de compra">
            <span><b>01</b> {{ $textoWeb('beneficio_1', 'Productos disponibles en línea') }}</span>
            <span><b>02</b> {{ $textoWeb('beneficio_2', 'Pedidos rápidos, sin registro') }}</span>
            <span><b>03</b> {{ $textoWeb('beneficio_3', 'Opciones de entrega configurables') }}</span>
        </section>
    @elseif(!$soloCatalogo)
    <section class="store-hero">
        <div class="store-hero__copy">
            <span class="eyebrow">{{ $tema === 'boutique' ? 'ACTIVEWEAR · ESTILO · MOVIMIENTO' : 'COMPRA DIRECTO · ATENCIÓN PERSONALIZADA' }}</span>
            <h1>{{ $configuracion->titulo ?: 'Encuentra lo que buscas y arma tu pedido' }}</h1>
            <p>{{ $configuracion->descripcion ?: 'Revisa nuestros productos disponibles y envía tu pedido en pocos minutos.' }}</p>
            <div class="hero-actions">
                <a class="button primary" href="{{ $urlCatalogo }}">{{ $configuracion->cta_texto ?: 'Ver productos' }}</a>
                @if($configuracion->whatsapp)
                    <a class="button secondary" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D+/', '', $configuracion->whatsapp) }}">Hablar por WhatsApp</a>
                @endif
            </div>
            <div class="store-benefits">
                <span>✓ Compra sencilla</span><span>✓ Pedido sin registro</span><span>✓ Atención directa</span>
            </div>
        </div>
        <aside class="hero-card">
            @if($tema === 'boutique')<div class="hero-card__monogram" aria-hidden="true">{{ $iniciales }}</div>@endif
            <span>{{ $tema === 'boutique' ? 'COLECCIÓN ACTIVA' : 'Compra sencilla' }}</span>
            <strong>{{ $tema === 'boutique' ? 'Diseñada para moverte contigo.' : 'Elige, confirma y recibe.' }}</strong>
            <p>{{ $tema === 'boutique' ? 'Prendas seleccionadas para entrenar, combinar y sentirte segura.' : 'Envía tu selección y la tienda confirmará los detalles contigo.' }}</p>
            @if($tema === 'boutique')<div class="hero-card__tags"><span>GYM</span><span>CONFORT</span><span>ESTILO</span></div>@endif
            <div><b>{{ $catalogo->count() }}</b><small>productos disponibles</small></div>
        </aside>
    </section>
    @endif

    @if(!$soloCatalogo && $tema === 'boutique')
        @php
            $categoriasDestacadas = $catalogo->pluck('nombre_categoria')->filter()->unique()->take(3)->values();
        @endphp
        <section class="collection-showcase" id="colecciones" aria-labelledby="collections-title">
            <header class="collection-showcase__heading">
                <div><span class="active-kicker">COMPRA POR CATEGORÍA</span><h2 id="collections-title">{{ $textoWeb('catalogo_titulo', 'Encuentra lo que buscas.') }}</h2></div>
                <p>{{ $textoWeb('catalogo_descripcion', 'Explora las categorías y elige tus productos favoritos.') }}</p>
            </header>
            <div class="collection-showcase__grid">
                @forelse($categoriasDestacadas as $indice => $categoria)
                    <a href="{{ $urlCatalogo }}?categoria={{ Str::slug($categoria) }}" class="collection-card {{ $indice === 0 ? 'collection-card--wide' : ($indice === 1 ? 'collection-card--dark' : 'collection-card--light') }}"><span>{{ str_pad((string)($indice + 1), 2, '0', STR_PAD_LEFT) }} / {{ mb_strtoupper($categoria) }}</span><strong>Explora {{ mb_strtolower($categoria) }}.</strong><em>Ver productos →</em></a>
                @empty
                    <a href="{{ $urlCatalogo }}" class="collection-card collection-card--wide"><span>CATÁLOGO</span><strong>Descubre nuestros productos.</strong><em>Comprar ahora →</em></a>
                @endforelse
            </div>
        </section>

        <section class="active-manifesto">
            <span>{{ $textoWeb('manifiesto_kicker', mb_strtoupper($tienda->nombre)) }}</span>
            <h2>{{ $textoWeb('manifiesto_titulo', 'Productos seleccionados para acompañarte todos los días.') }}</h2>
            <p>{{ $textoWeb('manifiesto_descripcion', 'Explora el catálogo y arma tu pedido de forma rápida y sencilla.') }}</p>
        </section>
    @endif

    @if($soloCatalogo)
        <section class="catalog-hero">
            <div><span class="active-kicker">{{ $textoWeb('catalogo_kicker', mb_strtoupper($tienda->nombre).' / TIENDA') }}</span><h1>{{ $textoWeb('catalogo_titulo', 'Encuentra lo que buscas.') }}</h1><p>{{ $textoWeb('catalogo_descripcion', 'Explora los productos disponibles, filtra por categoría y arma tu pedido en pocos minutos.') }}</p></div>
            <div class="catalog-hero__mark" aria-hidden="true">{{ $iniciales }}</div>
        </section>
    @endif

    @if($soloCatalogo)
    <section class="catalog-section" id="catalogo">
        <div class="section-heading">
            <div><span class="eyebrow">{{ $textoWeb('catalogo_kicker', 'CATÁLOGO') }}</span><h2>{{ $textoWeb('catalogo_seccion', 'Productos disponibles') }}</h2></div>
            <div class="catalog-tools">
                <label class="search-box"><span>⌕</span><input type="search" placeholder="Buscar producto" data-product-search></label>
                <select data-category-filter aria-label="Filtrar por categoría">
                    <option value="">Todas las categorías</option>
                    @foreach($catalogo->pluck('nombre_categoria')->filter()->unique()->sort() as $categoria)
                        <option value="{{ Str::slug($categoria) }}">{{ $categoria }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if(session('success'))<div class="store-alert success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="store-alert error"><strong>No pudimos crear el pedido.</strong><span>{{ $errors->first() }}</span></div>@endif

        @if(!$configuracion->activa)
            <div class="empty-store"><span>◷</span><h3>Pedidos temporalmente pausados</h3><p>Vuelve pronto o comunícate directamente con la tienda.</p></div>
        @elseif($catalogo->isEmpty())
            <div class="empty-store"><span>{{ $iniciales }}</span><h3>El catálogo está en preparación</h3><p>{{ $tienda->nombre }} está preparando sus próximos productos. Vuelve pronto para conocer las novedades.</p>@if($configuracion->instagram)<a class="button primary" href="{{ $configuracion->instagram }}" target="_blank" rel="noopener">Ver novedades en Instagram</a>@endif</div>
        @else
            <div class="product-grid" data-product-grid>
                @foreach($catalogo as $producto)
                    @php
                        $imagen = $producto->imagen_articulo ? asset($producto->imagen_articulo) : null;
                        $colores = collect(preg_split('/\s*(?:[,;|]|\by\b)\s*/iu', (string) $producto->color, -1, PREG_SPLIT_NO_EMPTY))->map(fn($valor) => trim($valor))->filter()->unique(fn($valor) => mb_strtolower($valor))->values();
                        $tallas = collect(preg_split('/\s*[,;|]\s*/u', (string) $producto->tamaño, -1, PREG_SPLIT_NO_EMPTY))->map(fn($valor) => trim($valor))->filter()->unique()->values();
                        $tieneVariantes = $colores->count() > 1 || $tallas->count() > 1;
                        $opcionesProducto = base64_encode(json_encode(['colores' => $colores, 'tallas' => $tallas], JSON_UNESCAPED_UNICODE));
                    @endphp
                    <article class="product-card" data-product-card data-category="{{ Str::slug($producto->nombre_categoria ?? '') }}" data-search="{{ Str::lower($producto->nombre_articulo.' '.$producto->descripcion_articulo.' '.$producto->referencia) }}">
                        <div class="product-card__image">
                            @if($imagen)<img src="{{ $imagen }}" alt="{{ $producto->nombre_articulo }}" loading="lazy">@else<span>{{ mb_substr($producto->nombre_articulo, 0, 1) }}</span>@endif
                            @if($producto->nombre_categoria)<small>{{ $producto->nombre_categoria }}</small>@endif
                        </div>
                        <div class="product-card__body">
                            <h3>{{ $producto->nombre_articulo }}</h3>
                            <p>{{ Str::limit($producto->descripcion_articulo, 90) }}</p>
                            @if($colores->isNotEmpty() || $tallas->isNotEmpty())<div class="product-meta">@if($colores->isNotEmpty()){{ $colores->count() > 1 ? $colores->count().' colores' : $colores->first() }}@endif @if($tallas->isNotEmpty()){{ $colores->isNotEmpty() ? '· ' : '' }}{{ $tallas->count() > 1 ? $tallas->count().' tallas' : 'Talla '.$tallas->first() }}@endif</div>@endif
                            <div class="product-card__footer">
                                <div><strong>{{ $configuracion->moneda }} {{ number_format($producto->precio_web, 2, ',', '.') }}</strong><small>{{ $producto->tipo_articulo === 'SERVICIO' ? 'Servicio' : number_format($producto->disponible, 0).' disponibles' }}</small></div>
                                <button type="button" class="add-product" data-add-product
                                    data-id="{{ $producto->id_articulo }}" data-name="{{ $producto->nombre_articulo }}"
                                    data-price="{{ $producto->precio_web }}" data-stock="{{ $producto->disponible }}" data-service="{{ $producto->tipo_articulo === 'SERVICIO' ? '1' : '0' }}"
                                    data-image="{{ $imagen }}" data-variant-options="{{ $opcionesProducto }}">{{ $tieneVariantes ? 'Elegir opciones' : 'Agregar' }}</button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="empty-filter" data-empty-filter hidden><h3>No encontramos coincidencias</h3><p>Prueba con otro nombre o categoría.</p></div>
        @endif
    </section>
    @elseif($tema === 'boutique')
        <section class="home-shop-cta">
            <div><span class="active-kicker">COMPRA FÁCIL Y DIRECTA</span><h2>{{ $textoWeb('catalogo_titulo', 'Elige. Agrega. Pide.') }}</h2><p>{{ $textoWeb('catalogo_descripcion', 'Entra al catálogo completo, descubre los productos y agrega tus favoritos al carrito.') }}</p></div>
            <a class="button primary" href="{{ $urlCatalogo }}">Ir al catálogo completo <span>→</span></a>
        </section>
    @endif

    @if(!$soloCatalogo)
    <section class="shopping-steps" id="como-comprar">
        <div class="shopping-steps__intro"><span class="eyebrow">COMPRA SIMPLE</span><h2>{{ $textoWeb('pasos_titulo', 'Tu pedido en tres pasos.') }}</h2><p>{{ $textoWeb('pasos_descripcion', 'Sin registros innecesarios. Elige tus productos y envía la solicitud directamente a la tienda.') }}</p></div>
        <div class="shopping-steps__list">
            <article><b>01</b><div><h3>{{ $textoWeb('paso_1_titulo', 'Explora') }}</h3><p>{{ $textoWeb('paso_1_descripcion', 'Revisa los productos disponibles y filtra por categoría.') }}</p></div></article>
            <article><b>02</b><div><h3>{{ $textoWeb('paso_2_titulo', 'Arma tu pedido') }}</h3><p>{{ $textoWeb('paso_2_descripcion', 'Agrega cantidades y completa tus datos de contacto.') }}</p></div></article>
            <article><b>03</b><div><h3>{{ $textoWeb('paso_3_titulo', 'Confirma') }}</h3><p>{{ $textoWeb('paso_3_descripcion', 'La tienda coordina contigo el pago y la forma de entrega.') }}</p></div></article>
        </div>
    </section>

    @if($tema === 'boutique')
        <section class="boutique-editorial">
            <div class="boutique-editorial__visual" aria-hidden="true"><span>{{ mb_strtoupper($partesNombre->first() ?: $tienda->nombre) }}</span><strong>{{ mb_strtoupper($partesNombre->slice(1)->implode(' ')) }}</strong><i>tienda en línea</i></div>
            <div class="boutique-editorial__copy"><span class="eyebrow">{{ $textoWeb('manifiesto_kicker', mb_strtoupper($tienda->nombre)) }}</span><h2>{{ $textoWeb('manifiesto_titulo', 'Una tienda creada para ti.') }}</h2><p>{{ $textoWeb('manifiesto_descripcion', 'Una experiencia de compra directa para encontrar productos y pedir desde donde estés.') }}</p><div class="boutique-editorial__points"><span>Catálogo actualizado</span><span>Pedido sin registro</span><span>Atención directa</span></div>@if($configuracion->instagram)<a class="text-link" href="{{ $configuracion->instagram }}" target="_blank" rel="noopener">Conocer {{ $tienda->nombre }} en Instagram <span>↗</span></a>@endif</div>
        </section>

        <section class="boutique-faq">
            <div><span class="eyebrow">ANTES DE PEDIR</span><h2>Lo importante, claro desde el inicio.</h2><p>Estas respuestas explican cómo comprar en la tienda en línea.</p></div>
            <div class="boutique-faq__items">
                <details open><summary>{{ $textoWeb('faq_1_pregunta', '¿Cómo sé si mi pedido fue recibido?') }}</summary><p>{{ $textoWeb('faq_1_respuesta', 'Al completar tus datos verás el número de pedido y podrás enviarlo directamente a '.$tienda->nombre.' por WhatsApp.') }}</p></details>
                <details><summary>{{ $textoWeb('faq_2_pregunta', '¿Cómo se realiza el pago?') }}</summary><p>{{ $textoWeb('faq_2_respuesta', 'Al elegir el método de pago verás los datos configurados por la tienda y podrás adjuntar el comprobante cuando corresponda.') }}</p></details>
                <details><summary>{{ $textoWeb('faq_3_pregunta', '¿Cómo se coordina la entrega?') }}</summary><p>{{ $textoWeb('faq_3_respuesta', 'La tienda confirmará contigo la disponibilidad, cobertura y condiciones de entrega de tu pedido.') }}</p></details>
                <details><summary>{{ $textoWeb('faq_4_pregunta', '¿Necesito crear una cuenta?') }}</summary><p>{{ $textoWeb('faq_4_respuesta', 'No. Puedes armar y enviar tu pedido como invitado usando tus datos de contacto.') }}</p></details>
            </div>
        </section>
    @endif

    <section class="store-contact" id="contacto">
        <div><span class="eyebrow">¿NECESITAS AYUDA?</span><h2>{{ $textoWeb('contacto_titulo', 'Estamos para atenderte') }}</h2><p>{{ $textoWeb('contacto_descripcion', $tienda->direccion ?: 'Comunícate directamente con nuestro equipo.') }}</p></div>
        <div class="contact-list">
            @if($tienda->telefono)<a href="tel:{{ $tienda->telefono }}"><small>Teléfono</small><strong>{{ $tienda->telefono }}</strong></a>@endif
            @if($tienda->correo)<a href="mailto:{{ $tienda->correo }}"><small>Correo</small><strong>{{ $tienda->correo }}</strong></a>@endif
            @if($configuracion->instagram)<a href="{{ $configuracion->instagram }}" target="_blank" rel="noopener"><small>Instagram</small><strong>Visitar perfil</strong></a>@endif
        </div>
    </section>
    @endif
</main>

<footer class="store-footer"><span>© {{ date('Y') }} {{ $tienda->nombre }}</span><small>{{ $textoWeb('footer_texto', 'Compra en línea con atención directa.') }}</small></footer>

<div class="variant-modal" data-variant-modal aria-hidden="true">
    <div class="variant-panel" role="dialog" aria-modal="true" aria-labelledby="variant-title">
        <button class="variant-close" type="button" data-close-variant aria-label="Cerrar">×</button>
        <div class="variant-product">
            <div class="variant-product__image" data-variant-image></div>
            <div><small>ELIGE TUS OPCIONES</small><h2 id="variant-title" data-variant-name>Producto</h2><strong><span>{{ $configuracion->moneda }}</span> <b data-variant-price>0,00</b></strong></div>
        </div>
        <div class="variant-options" data-color-options hidden><span>Color</span><div data-color-buttons></div></div>
        <div class="variant-options" data-size-options hidden><span>Talla</span><div data-size-buttons></div></div>
        <div class="variant-error" data-variant-error hidden>Selecciona todas las opciones antes de continuar.</div>
        <button class="button primary variant-add" type="button" data-confirm-variant>Agregar al pedido</button>
    </div>
</div>

<div class="cart-backdrop" data-cart-backdrop></div>
<aside class="cart-drawer" data-cart-drawer aria-hidden="true" aria-label="Carrito de pedido">
    <div class="cart-head"><div><small>TU SELECCIÓN</small><h2>Mi pedido</h2></div><button type="button" data-close-cart aria-label="Cerrar">×</button></div>
    <div class="cart-lines" data-cart-lines></div>
    <div class="cart-empty" data-cart-empty><span>⌑</span><strong>Tu pedido está vacío</strong><p>Agrega productos desde el catálogo.</p></div>
    <div class="cart-summary"><span>Total estimado</span><strong><small>{{ $configuracion->moneda }}</small> <b data-cart-total>0,00</b></strong></div>
    <button class="button primary checkout-button" type="button" data-open-checkout disabled>Continuar con el pedido</button>
</aside>

<div class="checkout-modal" data-checkout-modal aria-hidden="true">
    <div class="checkout-panel">
        <div class="checkout-head"><div><small>ÚLTIMO PASO</small><h2>Datos del pedido</h2><p>La tienda confirmará contigo disponibilidad, pago y entrega.</p></div><button type="button" data-close-checkout aria-label="Cerrar">×</button></div>
        <form method="POST" enctype="multipart/form-data" action="{{ $dominioPropio ? route('tienda-dominio.pedido.store') : route('tienda-publica.pedido.store', $tienda->slug) }}" data-checkout-form>
            @csrf
            <input type="hidden" name="items" data-checkout-items>
            <div class="checkout-grid">
                <label><span>Nombre y apellido *</span><input required name="cliente_nombre" value="{{ old('cliente_nombre') }}" maxlength="160" autocomplete="name"></label>
                <label><span>Teléfono / WhatsApp *</span><input required name="cliente_telefono" value="{{ old('cliente_telefono') }}" maxlength="30" autocomplete="tel"></label>
                <label><span>Cédula o RIF</span><input name="cliente_documento" value="{{ old('cliente_documento') }}" maxlength="30"></label>
                <label><span>Correo</span><input type="email" name="cliente_correo" value="{{ old('cliente_correo') }}" maxlength="160" autocomplete="email"></label>
                <label class="full"><span>Método de pago *</span><select name="id_metodo_pago" data-payment-method required @disabled($metodosPago->isEmpty())>
                    <option value="">Selecciona cómo deseas pagar</option>
                    @foreach($metodosPago as $metodo)
                        <option value="{{ $metodo->id_metodo }}" data-igtf="{{ $metodo->aplica_igtf && \App\Models\ConfiguracionOperativa::paraEmpresa((int) $tienda->id_empresa)->igtf_activo ? \App\Models\ConfiguracionOperativa::paraEmpresa((int) $tienda->id_empresa)->igtf_porcentaje : 0 }}" data-payment-details="{{ $metodo->datos_pago }}" data-requires-receipt="{{ $metodo->requiere_comprobante ? '1' : '0' }}" @selected((string) old('id_metodo_pago') === (string) $metodo->id_metodo)>{{ $metodo->nombre_metodo }}</option>
                    @endforeach
                </select></label>
                @if($metodosPago->isEmpty())
                    <div class="store-alert error full"><strong>La tienda aún no configuró métodos de pago.</strong><span>El pedido podrá enviarse cuando el administrador active al menos uno.</span></div>
                @endif
                <div class="payment-details full" data-payment-details-panel hidden><span>DATOS PARA REALIZAR EL PAGO</span><p data-payment-instructions></p></div>
                <div class="payment-proof full" data-payment-proof hidden><label for="comprobante_pago">Comprobante de pago <b data-proof-required-label>(opcional)</b></label><input id="comprobante_pago" type="file" name="comprobante" data-payment-proof-input accept="image/jpeg,image/png,image/webp"><small>JPG, PNG o WEBP · máximo 5 MB. Se guarda de forma privada para que la tienda lo revise.</small><img data-payment-proof-preview alt="Vista previa del comprobante" hidden></div>
                <label class="full"><span>Forma de entrega *</span><select name="tipo_entrega" data-delivery-type required>
                    @foreach($configuracion->entregas() as $entrega)<option value="{{ $entrega }}" @disabled($entrega === 'DELIVERY' && $zonasEntrega->isEmpty()) @selected(old('tipo_entrega') === $entrega)>{{ $entrega === 'DELIVERY' ? 'Delivery / envío' : 'Retiro en tienda' }}</option>@endforeach
                </select></label>
                <div class="delivery-fields full" data-delivery-address hidden>
                    <div class="delivery-zone-picker">
                        @php($zonaAnterior = $zonasEntrega->firstWhere('id', old('id_zona_entrega')))
                        <label>
                            <span>Zona de entrega *</span>
                            <input type="search" data-delivery-zone-search list="zonas-entrega-lista"
                                   value="{{ $zonaAnterior?->nombre }}"
                                   placeholder="Escribe y selecciona tu sector" autocomplete="off">
                            <small data-delivery-zone-summary>
                                {{ $zonaAnterior ? 'Tarifa '.$configuracion->moneda.' '.number_format((float)$zonaAnterior->precio, 2, ',', '.') : 'Selecciona una zona de la lista para calcular el delivery.' }}
                            </small>
                        </label>
                        <datalist id="zonas-entrega-lista">
                            @foreach($zonasEntrega as $zona)
                                <option value="{{ $zona->nombre }}" label="Tarifa {{ $configuracion->moneda }} {{ number_format((float)$zona->precio,2,',','.') }}"
                                        data-delivery-zone-option data-zone-id="{{ $zona->id }}"
                                        data-delivery-price="{{ number_format((float)$zona->precio,2,'.','') }}"></option>
                            @endforeach
                        </datalist>
                        <input type="hidden" name="id_zona_entrega" data-delivery-zone
                               value="{{ old('id_zona_entrega') }}"
                               data-delivery-price="{{ $zonaAnterior ? number_format((float)$zonaAnterior->precio, 2, '.', '') : '0' }}">
                    </div>
                    <label><span>Dirección de entrega *</span><textarea name="direccion_entrega" maxlength="600" rows="3" placeholder="Sector, calle, edificio o punto de referencia">{{ old('direccion_entrega') }}</textarea></label>
                    <label><span>Ubicación en Google Maps <small>(opcional)</small></span><input type="url" name="ubicacion_google_maps" value="{{ old('ubicacion_google_maps') }}" maxlength="700" placeholder="https://maps.app.goo.gl/..."></label>
                    <div class="location-actions">
                        <button type="button" class="location-button" data-use-location>⌖ Usar mi ubicación actual</button>
                        <a href="https://www.google.com/maps" target="_blank" rel="noopener">Buscar en Google Maps ↗</a>
                    </div>
                    <small class="location-help" data-location-status>La ubicación se agregará al mensaje de WhatsApp para facilitar la entrega.</small>
                </div>
                <label class="full"><span>Nota adicional</span><textarea name="notas" maxlength="600" rows="3" placeholder="Referencia, horario preferido u otra indicación">{{ old('notas') }}</textarea></label>
            </div>
            <div class="checkout-breakdown">
                <div><span>Productos</span><strong>{{ $configuracion->moneda }} <b data-checkout-subtotal>0,00</b></strong></div>
                <div><span>Delivery</span><strong>{{ $configuracion->moneda }} <b data-checkout-delivery>0,00</b></strong></div>
                <div data-checkout-igtf-row hidden><span>IGTF</span><strong>{{ $configuracion->moneda }} <b data-checkout-igtf>0,00</b></strong></div>
                <div class="checkout-total"><span>Total del pedido</span><strong>{{ $configuracion->moneda }} <b data-checkout-total>0,00</b></strong></div>
            </div>
            <button class="button primary" type="submit" data-submit-order data-payment-ready="{{ $metodosPago->isNotEmpty() ? '1' : '0' }}" @disabled($metodosPago->isEmpty())>Registrar pedido</button>
            <p class="checkout-note">El precio final incluye la tarifa de la zona seleccionada. La tienda revisará el pedido y su comprobante antes de confirmarlo.</p>
        </form>
    </div>
</div>

<script src="{{ asset('assets/js/storefront.js') }}?v={{ filemtime(public_path('assets/js/storefront.js')) }}" defer></script>
</body>
</html>
