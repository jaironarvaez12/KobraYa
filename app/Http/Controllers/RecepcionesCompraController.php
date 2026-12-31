<?php

namespace App\Http\Controllers;

use App\Actions\Inventario\ConfirmarRecepcionCompra;
use App\Http\Requests\RecepcionCompraCreateRequest;
use App\Models\OrdenCompra;
use App\Models\OrdenCompraDetalle;
use App\Models\RecepcionCompra;
use App\Services\GeneradorCodigoDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecepcionesCompraController extends Controller
{
    public function index(): View
    {
        $idTienda = $this->idTiendaActual();
        $recepciones = RecepcionCompra::query()
            ->with(['orden.proveedor'])
            ->where('id_tienda', $idTienda)
            ->latest('id_recepcion_compra')
            ->get();

        return view('RecepcionesCompra.index', compact('recepciones'));
    }

    public function create(OrdenCompra $ordenCompra): View
    {
        $this->autorizarOrden($ordenCompra);
        abort_unless(
            in_array($ordenCompra->estado, ['EMITIDA', 'PARCIALMENTE_RECIBIDA'], true),
            409,
            'La orden no admite nuevas recepciones.'
        );

        $ordenCompra->load(['detalles.articulo', 'proveedor', 'almacen']);

        return view('RecepcionesCompra.create', compact('ordenCompra'));
    }

    public function store(
        RecepcionCompraCreateRequest $request,
        OrdenCompra $ordenCompra,
        GeneradorCodigoDocumento $generadorCodigo
    ): RedirectResponse {
        $this->autorizarOrden($ordenCompra);
        $datos = $request->validated();
        $cantidades = collect($datos['detalles'])
            ->filter(fn (array $detalle) => (float) ($detalle['cantidad'] ?? 0) > 0);

        if ($cantidades->isEmpty()) {
            throw ValidationException::withMessages([
                'detalles' => 'Indique la cantidad recibida de al menos un artículo.',
            ]);
        }

        $recepcion = DB::transaction(function () use ($ordenCompra, $datos, $cantidades, $generadorCodigo) {
            $detallesOrden = OrdenCompraDetalle::query()
                ->where('id_orden_compra', $ordenCompra->id_orden_compra)
                ->whereIn('id_orden_compra_detalle', $cantidades->pluck('id_orden_compra_detalle'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id_orden_compra_detalle');

            if ($detallesOrden->count() !== $cantidades->count()) {
                throw ValidationException::withMessages([
                    'detalles' => 'Uno de los artículos no pertenece a esta orden.',
                ]);
            }

            $detallesRecepcion = [];
            foreach ($cantidades as $detalle) {
                $detalleOrden = $detallesOrden->get((int) $detalle['id_orden_compra_detalle']);
                $cantidad = round((float) $detalle['cantidad'], 4);
                $pendiente = round(
                    (float) $detalleOrden->cantidad - (float) $detalleOrden->cantidad_recibida,
                    4
                );

                if ($cantidad > $pendiente) {
                    throw ValidationException::withMessages([
                        'detalles' => "La cantidad de {$detalleOrden->descripcion} supera el pendiente de {$pendiente}.",
                    ]);
                }

                $detallesRecepcion[] = [
                    'id_orden_compra_detalle' => $detalleOrden->id_orden_compra_detalle,
                    'id_articulo' => $detalleOrden->id_articulo,
                    'cantidad' => $cantidad,
                ];
            }

            $recepcion = RecepcionCompra::query()->create([
                'id_orden_compra' => $ordenCompra->id_orden_compra,
                'id_empresa' => $ordenCompra->id_empresa,
                'id_tienda' => $ordenCompra->id_tienda,
                'id_almacen' => $ordenCompra->id_almacen,
                'id_proveedor' => $ordenCompra->id_proveedor,
                'codigo' => $generadorCodigo->siguiente(
                    $ordenCompra->id_empresa,
                    $ordenCompra->id_tienda,
                    'RECEPCION_COMPRA',
                    'REC'
                ),
                'estado' => 'BORRADOR',
                'observaciones' => $datos['observaciones'] ?? null,
                'creado_por' => Auth::id(),
            ]);

            $recepcion->detalles()->createMany($detallesRecepcion);

            return $recepcion;
        });

        return redirect()
            ->route('recepciones-compra.show', $recepcion)
            ->withSuccess('La recepción se guardó como borrador. Confírmela para actualizar el inventario.');
    }

    public function show(RecepcionCompra $recepcionCompra): View
    {
        $this->autorizarRecepcion($recepcionCompra);
        $recepcionCompra->load(['detalles.articulo', 'orden.proveedor']);

        return view('RecepcionesCompra.show', compact('recepcionCompra'));
    }

    public function confirmar(
        RecepcionCompra $recepcionCompra,
        ConfirmarRecepcionCompra $confirmarRecepcion
    ): RedirectResponse {
        $this->autorizarRecepcion($recepcionCompra);
        $confirmarRecepcion->ejecutar($recepcionCompra, (int) Auth::id());

        return redirect()
            ->route('recepciones-compra.show', $recepcionCompra)
            ->withSuccess('La recepción fue confirmada y el inventario quedó actualizado.');
    }

    private function idTiendaActual(): int
    {
        $idTienda = (int) session('tienda_actual');
        abort_if($idTienda <= 0, 409, 'Debe seleccionar una tienda antes de continuar.');

        return $idTienda;
    }

    private function autorizarOrden(OrdenCompra $ordenCompra): void
    {
        abort_unless($ordenCompra->id_tienda === $this->idTiendaActual(), 404);
    }

    private function autorizarRecepcion(RecepcionCompra $recepcionCompra): void
    {
        abort_unless($recepcionCompra->id_tienda === $this->idTiendaActual(), 404);
    }
}
