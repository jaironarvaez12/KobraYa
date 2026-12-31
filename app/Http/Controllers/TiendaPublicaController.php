<?php

namespace App\Http\Controllers;

use App\Models\DominioTienda;
use App\Models\Metodos_PagosModel;
use App\Models\PedidoWeb;
use App\Models\TiendaWebConfiguracion;
use App\Models\TiendasModel;
use App\Models\ZonaEntrega;
use App\Services\GestionPedidosWeb;
use App\Services\GestionSuscripciones;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TiendaPublicaController extends Controller
{
    public function __construct(
        private readonly GestionPedidosWeb $pedidos,
        private readonly GestionSuscripciones $suscripciones,
    ) {}

    public function inicioPorSlug(string $slug): View
    {
        return $this->renderizar($this->porSlug($slug), false, false);
    }

    public function catalogoPorSlug(string $slug): View
    {
        return $this->renderizar($this->porSlug($slug), false, true);
    }

    public function inicioPorDominio(Request $request): View
    {
        return $this->renderizar($this->porDominio($request->getHost()), true, false);
    }

    public function catalogoPorDominio(Request $request): View
    {
        return $this->renderizar($this->porDominio($request->getHost()), true, true);
    }

    public function guardarPorSlug(Request $request, string $slug): RedirectResponse
    {
        return $this->guardar($request, $this->porSlug($slug), false);
    }

    public function guardarPorDominio(Request $request): RedirectResponse
    {
        return $this->guardar($request, $this->porDominio($request->getHost()), true);
    }

    public function estadoPorSlug(string $slug, string $token): View
    {
        return $this->renderizarEstado($this->porSlug($slug), $token, false);
    }

    public function estadoPorDominio(Request $request, string $token): View
    {
        return $this->renderizarEstado($this->porDominio($request->getHost()), $token, true);
    }

    public function comprobantePublico(Request $request, string $token): StreamedResponse
    {
        $pedido = PedidoWeb::where('token_publico', $token)->firstOrFail();
        $ruta = (string) $pedido->comprobante_path;
        $prefijo = 'comprobantes-pedidos/'.$pedido->id_tienda.'/';
        abort_unless($ruta !== '' && str_starts_with($ruta, $prefijo) && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->response(
            $ruta,
            $pedido->comprobante_nombre_original ?: null,
            [
                'Content-Type' => $pedido->comprobante_mime ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }

    public function marca(string $slug, string $tipo): StreamedResponse
    {
        abort_unless(in_array($tipo, ['logo', 'logo-oscuro', 'favicon', 'portada'], true), 404);
        $tienda = $this->porSlug($slug);
        if ($tipo === 'portada') {
            $ruta = $this->configuracion($tienda)->portada_imagen;
            abort_unless($ruta && str_starts_with($ruta, 'tenant-storefront/') && Storage::disk('local')->exists($ruta), 404);
            return Storage::disk('local')->response($ruta, null, ['Cache-Control' => 'public, max-age=900', 'X-Content-Type-Options' => 'nosniff']);
        }
        $columna = ['logo' => 'imagen', 'logo-oscuro' => 'imagen_oscura', 'favicon' => 'favicon'][$tipo];
        $ruta = $tienda->{$columna};
        abort_unless($ruta && str_starts_with($ruta, 'tenant-branding/') && Storage::disk('local')->exists($ruta), 404);
        return Storage::disk('local')->response($ruta, null, ['Cache-Control' => 'public, max-age=900', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function renderizar(TiendasModel $tienda, bool $dominioPropio, bool $soloCatalogo): View
    {
        $this->ocultarHerramientasDesarrollo();
        $configuracion = $this->configuracion($tienda);
        $catalogo = $configuracion->activa ? $this->pedidos->catalogo($tienda, $configuracion) : collect();
        $metodosPago = Metodos_PagosModel::query()
            ->where('id_tienda', $tienda->id_tienda)
            ->where('activo', 'SI')
            ->where('visible_web', true)
            ->orderBy('nombre_metodo')
            ->get();
        $zonasEntrega = ZonaEntrega::query()
            ->where('id_tienda', $tienda->id_tienda)
            ->where('activa', true)
            ->orderBy('orden')->orderBy('precio')->orderBy('nombre')
            ->get();
        $logo = $tienda->imagen
            ? (str_starts_with($tienda->imagen, 'tenant-branding/') ? route('tienda-publica.marca', [$tienda->slug, 'logo']) : asset($tienda->imagen))
            : null;
        return view('tienda-publica.inicio', compact('tienda', 'configuracion', 'catalogo', 'metodosPago', 'zonasEntrega', 'logo', 'dominioPropio', 'soloCatalogo'));
    }

    private function guardar(Request $request, TiendasModel $tienda, bool $dominioPropio): RedirectResponse
    {
        $configuracion = $this->configuracion($tienda);
        $suscripcion = $this->suscripciones->evaluarVencimiento($tienda->id_tienda);
        if ($tienda->estado_plataforma !== 'ACTIVA' || ! $suscripcion?->estaVigente()) {
            throw ValidationException::withMessages(['pedido' => 'Esta tienda no puede recibir pedidos temporalmente.']);
        }

        $datos = $request->validate([
            'cliente_nombre' => ['required', 'string', 'max:160'],
            'cliente_documento' => ['nullable', 'string', 'max:30'],
            'cliente_telefono' => ['required', 'string', 'max:30'],
            'cliente_correo' => ['nullable', 'email', 'max:160'],
            'tipo_entrega' => ['required', 'in:RETIRO,DELIVERY'],
            'id_metodo_pago' => [
                'required',
                'integer',
                Rule::exists('metodos_pagos', 'id_metodo')->where(
                    fn ($query) => $query->where('id_tienda', $tienda->id_tienda)->where('activo', 'SI')
                        ->where('visible_web', true)
                ),
            ],
            'id_zona_entrega' => [
                'nullable',
                'required_if:tipo_entrega,DELIVERY',
                'integer',
                Rule::exists('zonas_entrega', 'id')->where(
                    fn ($query) => $query->where('id_tienda', $tienda->id_tienda)->where('activa', true)
                ),
            ],
            'direccion_entrega' => ['nullable', 'required_if:tipo_entrega,DELIVERY', 'string', 'max:600'],
            'ubicacion_google_maps' => [
                'nullable',
                'url:http,https',
                'max:700',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $this->esEnlaceGoogleMaps((string) $value)) {
                        $fail('La ubicación debe ser un enlace válido de Google Maps.');
                    }
                },
            ],
            'notas' => ['nullable', 'string', 'max:600'],
            'comprobante' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'items' => ['required', 'json'],
        ]);
        $metodoPago = Metodos_PagosModel::query()
            ->where('id_tienda', $tienda->id_tienda)
            ->where('activo', 'SI')
            ->where('visible_web', true)
            ->findOrFail($datos['id_metodo_pago']);
        $datos['metodo_pago_nombre'] = $metodoPago->nombre_metodo;
        $datos['metodo_pago_datos'] = $metodoPago->datos_pago;

        if ($metodoPago->requiere_comprobante && ! $request->hasFile('comprobante')) {
            throw ValidationException::withMessages(['comprobante' => 'Debes cargar el comprobante para este método de pago.']);
        }

        $zonaEntrega = null;
        if ($datos['tipo_entrega'] === 'DELIVERY') {
            $zonaEntrega = ZonaEntrega::where('id_tienda', $tienda->id_tienda)
                ->where('activa', true)->findOrFail($datos['id_zona_entrega']);
        }
        $datos['id_zona_entrega'] = $zonaEntrega?->id;
        $datos['zona_entrega_nombre'] = $zonaEntrega?->nombre;
        $datos['costo_delivery'] = $zonaEntrega ? (float) $zonaEntrega->precio : 0;

        $rutaComprobante = null;
        if ($request->hasFile('comprobante')) {
            $archivo = $request->file('comprobante');
            $rutaComprobante = $archivo->store('comprobantes-pedidos/'.$tienda->id_tienda, 'local');
            $datos['comprobante_path'] = $rutaComprobante;
            $datos['comprobante_nombre_original'] = Str::limit(basename($archivo->getClientOriginalName()), 240, '');
            $datos['comprobante_mime'] = $archivo->getMimeType();
        }

        $lineas = json_decode($datos['items'], true, flags: JSON_THROW_ON_ERROR);
        try {
            $pedido = $this->pedidos->crear($tienda, $configuracion, $datos, is_array($lineas) ? $lineas : []);
        } catch (\Throwable $e) {
            if ($rutaComprobante) {
                Storage::disk('local')->delete($rutaComprobante);
            }
            throw $e;
        }

        return $dominioPropio
            ? redirect()->to('/pedido/'.$pedido->token_publico)
            : redirect()->route('tienda-publica.pedido.estado', [$tienda->slug, $pedido->token_publico]);
    }

    private function renderizarEstado(TiendasModel $tienda, string $token, bool $dominioPropio): View
    {
        $this->ocultarHerramientasDesarrollo();
        $pedido = PedidoWeb::with(['detalles', 'metodoPago'])->where('id_tienda', $tienda->id_tienda)->where('token_publico', $token)->firstOrFail();
        $configuracion = $this->configuracion($tienda);
        $comprobanteUrl = $this->urlComprobante($pedido);
        $mensajeWhatsapp = $this->mensajeWhatsapp($tienda, $pedido);
        $numeroWhatsapp = $this->numeroWhatsapp($configuracion->whatsapp ?: $tienda->telefono);
        $whatsappUrl = $numeroWhatsapp ? 'https://wa.me/'.$numeroWhatsapp.'?text='.rawurlencode($mensajeWhatsapp) : null;
        $catalogoUrl = $dominioPropio ? url('/catalogo') : route('tienda-publica.catalogo', $tienda->slug);
        return view('tienda-publica.pedido', compact('tienda', 'pedido', 'configuracion', 'dominioPropio', 'mensajeWhatsapp', 'whatsappUrl', 'comprobanteUrl', 'catalogoUrl'));
    }

    private function configuracion(TiendasModel $tienda): TiendaWebConfiguracion
    {
        return TiendaWebConfiguracion::firstOrCreate(['id_tienda' => $tienda->id_tienda], [
            'id_almacen' => $tienda->configuracionWeb?->id_almacen,
            'activa' => true, 'moneda' => 'USD', 'reserva_minutos' => 120,
        ]);
    }

    private function porSlug(string $slug): TiendasModel
    {
        return TiendasModel::with('configuracionWeb')->where('slug', $slug)->firstOrFail();
    }

    private function porDominio(string $host): TiendasModel
    {
        $dominio = DominioTienda::with('tienda.configuracionWeb')
            ->where('dominio', strtolower($host))->where('estado', 'VERIFICADO')->firstOrFail();
        return $dominio->tienda;
    }

    private function ocultarHerramientasDesarrollo(): void
    {
        if (app()->bound('debugbar')) {
            app('debugbar')->disable();
        }
    }

    private function numeroWhatsapp(?string $numero): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $numero);
        if (! $digitos) {
            return null;
        }
        if (str_starts_with($digitos, '0')) {
            return '58'.substr($digitos, 1);
        }
        if (strlen($digitos) === 10 && str_starts_with($digitos, '4')) {
            return '58'.$digitos;
        }
        return $digitos;
    }

    private function mensajeWhatsapp(TiendasModel $tienda, PedidoWeb $pedido): string
    {
        $lineas = [
            "Hola, realicé un pedido en {$tienda->nombre}.",
            '',
            "Pedido: {$pedido->codigo}",
            "Cliente: {$pedido->cliente_nombre}",
            "Teléfono: {$pedido->cliente_telefono}",
        ];
        if ($pedido->cliente_documento) {
            $lineas[] = "Cédula / RIF: {$pedido->cliente_documento}";
        }
        $lineas[] = 'Forma de pago: '.($pedido->metodo_pago_nombre ?: 'Por confirmar');
        $lineas[] = 'Entrega: '.($pedido->tipo_entrega === 'DELIVERY' ? 'Delivery / envío' : 'Retiro en tienda');
        if ($pedido->zona_entrega_nombre) {
            $lineas[] = "Zona: {$pedido->zona_entrega_nombre}";
        }
        if ($pedido->direccion_entrega) {
            $lineas[] = "Dirección: {$pedido->direccion_entrega}";
        }
        if ($pedido->ubicacion_google_maps) {
            $lineas[] = "Ubicación en Google Maps: {$pedido->ubicacion_google_maps}";
        }
        $lineas[] = '';
        $lineas[] = 'Productos:';
        foreach ($pedido->detalles as $detalle) {
            $cantidad = rtrim(rtrim(number_format((float) $detalle->cantidad, 2, '.', ''), '0'), '.');
            $subtotal = number_format((float) $detalle->subtotal, 2, ',', '.');
            $variantes = collect([
                $detalle->variante_color ? 'Color: '.$detalle->variante_color : null,
                $detalle->variante_talla ? 'Talla: '.$detalle->variante_talla : null,
            ])->filter()->implode(' · ');
            $lineas[] = "• {$cantidad} x {$detalle->nombre}".($variantes ? " ({$variantes})" : '')." — {$pedido->moneda} {$subtotal}";
        }
        $lineas[] = '';
        $lineas[] = 'Subtotal: '.$pedido->moneda.' '.number_format((float) $pedido->subtotal, 2, ',', '.');
        if ((float) $pedido->igtf_monto > 0) $lineas[] = 'IGTF: '.$pedido->moneda.' '.number_format((float) $pedido->igtf_monto, 2, ',', '.');
        if ((float) $pedido->costo_delivery > 0) {
            $lineas[] = 'Delivery: '.$pedido->moneda.' '.number_format((float) $pedido->costo_delivery, 2, ',', '.');
        }
        $lineas[] = 'Total: '.$pedido->moneda.' '.number_format((float) $pedido->total, 2, ',', '.');
        if ($pedido->comprobante_path) {
            $lineas[] = 'Comprobante de pago: cargado en el pedido';
        }
        if ($pedido->notas) {
            $lineas[] = "Nota: {$pedido->notas}";
        }
        $lineas[] = '';
        $lineas[] = 'El pedido queda pendiente de confirmación de la tienda.';
        return implode("\n", $lineas);
    }

    private function urlComprobante(PedidoWeb $pedido): ?string
    {
        if (! $pedido->comprobante_path) {
            return null;
        }

        return URL::temporarySignedRoute(
            'tienda-publica.comprobante',
            now()->addDays(30),
            ['token' => $pedido->token_publico]
        );
    }

    private function esEnlaceGoogleMaps(string $url): bool
    {
        if ($url === '') {
            return true;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host === 'google.com'
            || str_ends_with($host, '.google.com')
            || $host === 'maps.app.goo.gl'
            || $host === 'goo.gl';
    }
}
