<?php

namespace App\Http\Controllers;

use App\Models\AlmacenesModel;
use App\Models\ArticulosModel;
use App\Models\ConfiguracionOperativa;
use App\Models\OfertaSolicitudCompra;
use App\Models\Moneda;
use App\Models\OrdenCompra;
use App\Models\ProveedoresModel;
use App\Models\SolicitudCompra;
use App\Models\TiendasModel;
use App\Services\GeneradorCodigoDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SolicitudesCompraController extends Controller
{
    public function index(): View
    {
        $solicitudes = SolicitudCompra::query()
            ->with(['almacen', 'creador'])
            ->where('id_tienda', $this->tiendaId())
            ->latest()
            ->get();

        return view('SolicitudesCompra.index', compact('solicitudes'));
    }

    public function create(): View|RedirectResponse
    {
        $tiendaId = $this->tiendaId();
        $tienda = TiendasModel::findOrFail($tiendaId);
        if (ConfiguracionOperativa::paraEmpresa($tienda->id_empresa)->modo_compras !== 'COMPLETA') {
            return redirect()->route('compras.nueva');
        }

        $almacenes = AlmacenesModel::where('id_tienda', $tiendaId)->orderBy('nombre_almacen')->get();
        $articulos = ArticulosModel::where('id_tienda', $tiendaId)->orderBy('nombre_articulo')->get();

        return view('SolicitudesCompra.create', compact('almacenes', 'articulos'));
    }

    public function store(Request $request, GeneradorCodigoDocumento $generador): RedirectResponse
    {
        $datos = $request->validate([
            'id_almacen' => ['required', 'integer'],
            'motivo' => ['required', 'string', 'max:250'],
            'fecha_requerida' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1'],
            'detalles.*.id_articulo' => ['required', 'integer'],
            'detalles.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'detalles.*.observaciones' => ['nullable', 'string', 'max:250'],
        ]);
        $tienda = TiendasModel::findOrFail($this->tiendaId());
        $this->validarMaestros($tienda->id_tienda, $datos['id_almacen'], collect($datos['detalles'])->pluck('id_articulo')->all());

        $solicitud = DB::transaction(function () use ($datos, $tienda, $generador) {
            if (ConfiguracionOperativa::paraEmpresa($tienda->id_empresa)->modo_compras !== 'COMPLETA') {
                throw ValidationException::withMessages([
                    'solicitud' => 'La empresa debe tener activa la modalidad Solicitud y orden para crear nuevas solicitudes.',
                ]);
            }

            $solicitud = SolicitudCompra::create([
                'id_empresa' => $tienda->id_empresa,
                'id_tienda' => $tienda->id_tienda,
                'id_almacen' => $datos['id_almacen'],
                'codigo' => $generador->siguiente($tienda->id_empresa, $tienda->id_tienda, 'SOLICITUD_COMPRA', 'SC'),
                'estado' => 'EN_ANALISIS',
                'motivo' => trim($datos['motivo']),
                'fecha_requerida' => $datos['fecha_requerida'] ?? null,
                'observaciones' => $datos['observaciones'] ?? null,
                'creado_por' => Auth::id(),
            ]);
            $solicitud->detalles()->createMany($datos['detalles']);

            return $solicitud;
        });

        return redirect()->route('solicitudes-compra.show', $solicitud)->withSuccess('Solicitud creada. Ahora puede comparar proveedores.');
    }

    public function show(SolicitudCompra $solicitudesCompra): View
    {
        $this->autorizar($solicitudesCompra);
        $solicitudesCompra->load(['detalles.articulo', 'detalles.ofertas.proveedor', 'almacen', 'creador']);
        $proveedores = ProveedoresModel::where('id_tienda', $this->tiendaId())->where('activo', 'SI')->orderBy('nombre_proveedor')->get();
        $monedas = Moneda::where('id_tienda', $this->tiendaId())->where('activo', 'SI')
            ->orderByDesc('es_principal')->orderBy('abreviatura_moneda')->get();
        $ordenGenerada = OrdenCompra::where('id_tienda', $this->tiendaId())
            ->where('solicitud_compra_id', $solicitudesCompra->id)->oldest('id_orden_compra')->first();

        $comparacion = $proveedores->map(function ($proveedor) use ($solicitudesCompra) {
            $ofertas = $solicitudesCompra->detalles->flatMap->ofertas->where('id_proveedor', $proveedor->id_proveedor);
            $monedasOferta = $ofertas->pluck('moneda')->unique();
            $moneda = $monedasOferta->count() === 1 ? $monedasOferta->first() : null;
            $completa = $moneda !== null && $ofertas->count() === $solicitudesCompra->detalles->count();
            $total = $ofertas->sum(function ($oferta) {
                $cantidad = (float) $oferta->detalle->cantidad;
                $base = round($cantidad * (float) $oferta->precio_unitario, 2);
                return $base + round($base * (float) $oferta->porcentaje_impuesto / 100, 2);
            });

            return (object) ['proveedor' => $proveedor, 'ofertas' => $ofertas, 'moneda' => $moneda, 'completa' => $completa, 'total' => $total];
        })->filter(fn ($fila) => $fila->ofertas->isNotEmpty())
            ->sortBy([['moneda', 'asc'], ['completa', 'desc'], ['total', 'asc']])->values();

        return view('SolicitudesCompra.show', compact('solicitudesCompra', 'proveedores', 'comparacion', 'monedas', 'ordenGenerada'));
    }

    public function guardarOferta(Request $request, SolicitudCompra $solicitudesCompra): RedirectResponse
    {
        $this->autorizar($solicitudesCompra);
        $datos = $request->validate([
            'id_proveedor' => ['required', 'integer'],
            'moneda' => ['required', 'string', 'size:3'],
            'dias_entrega' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'precios' => ['required', 'array'],
            'precios.*' => ['required', 'numeric', 'gt:0'],
            'impuestos' => ['nullable', 'array'],
            'impuestos.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        abort_unless(ProveedoresModel::where('id_tienda', $this->tiendaId())
            ->where('activo', 'SI')->where('id_proveedor', $datos['id_proveedor'])->exists(), 422);
        abort_unless(Moneda::where('id_tienda', $this->tiendaId())->where('activo', 'SI')
            ->where('abreviatura_moneda', strtoupper($datos['moneda']))->exists(), 422);

        DB::transaction(function () use ($datos, $solicitudesCompra) {
            $solicitudesCompra = $this->bloquearSolicitudEnAnalisis($solicitudesCompra);
            foreach ($solicitudesCompra->detalles as $detalle) {
                if (! array_key_exists($detalle->id, $datos['precios'])) {
                    throw ValidationException::withMessages(['precios' => 'Debe indicar el precio de todos los productos.']);
                }
                OfertaSolicitudCompra::updateOrCreate(
                    ['solicitud_compra_detalle_id' => $detalle->id, 'id_proveedor' => $datos['id_proveedor']],
                    [
                        'moneda' => strtoupper($datos['moneda']),
                        'precio_unitario' => $datos['precios'][$detalle->id],
                        'porcentaje_impuesto' => $datos['impuestos'][$detalle->id] ?? 0,
                        'dias_entrega' => $datos['dias_entrega'] ?? null,
                        'referencia' => $datos['referencia'] ?? null,
                        'creado_por' => Auth::id(),
                    ]
                );
            }
        });

        return back()->withSuccess('Oferta guardada en el análisis de mercado.');
    }

    public function generarOrden(Request $request, SolicitudCompra $solicitudesCompra, GeneradorCodigoDocumento $generador): RedirectResponse
    {
        $this->autorizar($solicitudesCompra);
        $datos = $request->validate(['id_proveedor' => ['required', 'integer']]);
        $orden = DB::transaction(function () use ($datos, $solicitudesCompra, $generador) {
            $solicitudesCompra = $this->bloquearSolicitudEnAnalisis($solicitudesCompra);
            $solicitudesCompra->load(['detalles.ofertas', 'detalles.articulo']);
            $detallesOrden = [];
            $subtotal = 0;
            $impuesto = 0;
            $moneda = null;

            foreach ($solicitudesCompra->detalles as $detalle) {
                $oferta = $detalle->ofertas->firstWhere('id_proveedor', (int) $datos['id_proveedor']);
                if (! $oferta) {
                    throw ValidationException::withMessages(['id_proveedor' => 'La oferta del proveedor está incompleta.']);
                }
                $moneda ??= $oferta->moneda;
                if ($moneda !== $oferta->moneda) {
                    throw ValidationException::withMessages(['id_proveedor' => 'La oferta debe usar una sola moneda.']);
                }
                $base = round((float) $detalle->cantidad * (float) $oferta->precio_unitario, 2);
                $iva = round($base * (float) $oferta->porcentaje_impuesto / 100, 2);
                $subtotal += $base;
                $impuesto += $iva;
                $detallesOrden[] = [
                    'id_articulo' => $detalle->id_articulo,
                    'descripcion' => $detalle->articulo->nombre_articulo,
                    'cantidad' => $detalle->cantidad,
                    'cantidad_recibida' => 0,
                    'precio_unitario' => $oferta->precio_unitario,
                    'porcentaje_impuesto' => $oferta->porcentaje_impuesto,
                    'subtotal' => $base,
                    'impuesto' => $iva,
                    'total' => $base + $iva,
                ];
            }

            $orden = OrdenCompra::create([
                'solicitud_compra_id' => $solicitudesCompra->id,
                'id_empresa' => $solicitudesCompra->id_empresa,
                'id_tienda' => $solicitudesCompra->id_tienda,
                'id_almacen' => $solicitudesCompra->id_almacen,
                'id_proveedor' => $datos['id_proveedor'],
                'codigo' => $generador->siguiente($solicitudesCompra->id_empresa, $solicitudesCompra->id_tienda, 'ORDEN_COMPRA', 'OC'),
                'tipo_compra' => 'ORDEN',
                'estado' => 'EMITIDA',
                'moneda' => $moneda,
                'subtotal' => $subtotal,
                'impuesto' => $impuesto,
                'total' => $subtotal + $impuesto,
                'observaciones' => 'Generada desde '.$solicitudesCompra->codigo.'.',
                'fecha_emision' => now(),
                'creado_por' => Auth::id(),
            ]);
            $orden->detalles()->createMany($detallesOrden);
            $solicitudesCompra->update(['estado' => 'ORDENADA']);

            return $orden;
        });

        return redirect()->route('ordenes-compra.show', $orden)->withSuccess('Orden generada desde el análisis de mercado.');
    }

    private function bloquearSolicitudEnAnalisis(SolicitudCompra $solicitud): SolicitudCompra
    {
        $actual = SolicitudCompra::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
        if ($actual->estado !== 'EN_ANALISIS') {
            throw ValidationException::withMessages(['solicitud' => 'La solicitud ya no admite cambios ni una nueva orden.']);
        }

        return $actual;
    }

    private function validarMaestros(int $tiendaId, int $almacenId, array $articulos): void
    {
        abort_unless(AlmacenesModel::where('id_tienda', $tiendaId)->where('id_almacen', $almacenId)->exists(), 422);
        abort_unless(ArticulosModel::where('id_tienda', $tiendaId)->whereIn('id_articulo', $articulos)->count() === count(array_unique($articulos)), 422);
    }

    private function tiendaId(): int
    {
        $id = (int) session('tienda_actual');
        abort_if($id <= 0, 409, 'Seleccione una tienda.');
        return $id;
    }

    private function autorizar(SolicitudCompra $solicitud): void
    {
        abort_unless((int) $solicitud->id_tienda === $this->tiendaId(), 404);
    }
}
