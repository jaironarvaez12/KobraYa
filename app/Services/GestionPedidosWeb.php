<?php

namespace App\Services;

use App\Models\ArticulosModel;
use App\Models\MovimientoInventario;
use App\Models\PedidoWeb;
use App\Models\ReservaInventario;
use App\Models\TiendaWebConfiguracion;
use App\Models\TiendasModel;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GestionPedidosWeb
{
    public function __construct(private readonly PreciosCatalogo $precios) {}

    public function catalogo(TiendasModel $tienda, TiendaWebConfiguracion $configuracion): Collection
    {
        if (! $configuracion->id_almacen) {
            return collect();
        }

        $kit = app(ProductosCompuestos::class)->sqlDisponible((int) $tienda->id_tienda, (int) $configuracion->id_almacen);
        $reservado = DB::table('reservas_inventario')
            ->selectRaw('id_articulo, id_almacen, SUM(cantidad) as reservado')
            ->where('id_tienda', $tienda->id_tienda)
            ->where('estado', 'ACTIVA')
            ->where('vence_en', '>', now())
            ->groupBy('id_articulo', 'id_almacen');

        $factor = $this->factorWeb($tienda, $configuracion);
        if ($factor === null) {
            return collect();
        }

        return DB::table('articulos as a')
            ->leftJoin('categorias as c', 'c.id_categoria', '=', 'a.id_categoria')
            ->leftJoin('stock_almacenes as s', function ($join) use ($configuracion) {
                $join->on('s.id_articulo', '=', 'a.id_articulo')
                    ->where('s.id_almacen', '=', $configuracion->id_almacen);
            })
            ->leftJoinSub($reservado, 'r', function ($join) {
                $join->on('r.id_articulo', '=', 'a.id_articulo')
                    ->on('r.id_almacen', '=', 's.id_almacen');
            })
            ->where('a.id_tienda', $tienda->id_tienda)
            ->where('a.estatus', 'ACTIVO')
            ->where('a.activo', 'SI')
            ->where('a.web', 'SI')
            ->where(fn ($query) => $query->where('a.tipo_articulo', 'SERVICIO')->orWhereRaw("CASE WHEN a.tipo_articulo = 'COMPUESTO' THEN $kit ELSE s.stock_actual - COALESCE(r.reservado, 0) END > 0"))
            ->select([
                'a.id_articulo', 'a.nombre_articulo', 'a.descripcion_articulo', 'a.tipo_articulo',
                'a.imagen_articulo', 'a.color', 'a.tamaño', 'a.referencia',
                'c.nombre_categoria',
            ])
            ->selectRaw('CASE WHEN COALESCE(a.tarifa_publico, 0) > 0 THEN a.tarifa_publico ELSE a.precio END as precio_web')
            ->selectRaw("CASE WHEN a.tipo_articulo = 'COMPUESTO' THEN $kit ELSE s.stock_actual - COALESCE(r.reservado, 0) END as disponible")
            ->orderBy('a.nombre_articulo')
            ->get()->filter(fn ($producto) => $factor === 1.0 || round((float) $producto->precio_web * $factor, 2) > 0)
            ->each(function ($producto) use ($factor) {
                $producto->precio_web = round((float) $producto->precio_web * $factor, 2);
            })->values();
    }

    public function crear(TiendasModel $tienda, TiendaWebConfiguracion $configuracion, array $datos, array $lineas): PedidoWeb
    {
        if (! $configuracion->activa || ! $configuracion->id_almacen) {
            throw ValidationException::withMessages(['pedido' => 'La tienda no está recibiendo pedidos en este momento.']);
        }

        $lineasNormalizadas = collect($lineas)->map(fn ($linea) => [
            'id_articulo' => (int) ($linea['id_articulo'] ?? 0),
            'cantidad' => round((float) ($linea['cantidad'] ?? 0), 4),
            'variante_color' => trim((string) ($linea['variante_color'] ?? '')),
            'variante_talla' => trim((string) ($linea['variante_talla'] ?? '')),
        ])->filter(fn ($linea) => $linea['id_articulo'] > 0 && $linea['cantidad'] > 0)->values();

        if ($lineasNormalizadas->isEmpty() || $lineasNormalizadas->count() > 50) {
            throw ValidationException::withMessages(['items' => 'Agrega entre 1 y 50 productos válidos al pedido.']);
        }

        $cantidades = $lineasNormalizadas->groupBy('id_articulo')
            ->map(fn ($grupo) => round((float) $grupo->sum('cantidad'), 4));

        return DB::transaction(function () use ($tienda, $configuracion, $datos, $cantidades, $lineasNormalizadas) {
            // El catálogo y su denominación deben leerse juntos si se cambia de moneda.
            $tienda = TiendasModel::whereKey($tienda->getKey())->lockForUpdate()->firstOrFail();
            $factor = $this->factorWeb($tienda, $configuracion)
                ?? throw ValidationException::withMessages(['pedido' => 'No hay una tasa disponible para los precios de esta tienda.']);
            $articulos = ArticulosModel::query()
                ->where('id_tienda', $tienda->id_tienda)
                ->where('estatus', 'ACTIVO')->where('activo', 'SI')->where('web', 'SI')
                ->whereIn('id_articulo', $cantidades->keys())
                ->get()->keyBy('id_articulo');

            if ($articulos->count() !== $cantidades->count()) {
                throw ValidationException::withMessages(['items' => 'Uno de los productos ya no está disponible.']);
            }

            $vence = now()->addMinutes(max(15, min(1440, (int) $configuracion->reserva_minutos)));
            $preparadas = [];
            $subtotal = 0;

            $necesidades = app(ProductosCompuestos::class)->necesidades((int) $tienda->id_tienda, $cantidades);
            foreach ($necesidades as $idArticulo => $cantidad) {
                $stock = DB::table('stock_almacenes')
                    ->where('id_almacen', $configuracion->id_almacen)
                    ->where('id_articulo', $idArticulo)
                    ->lockForUpdate()->first();
                $reservado = (float) DB::table('reservas_inventario')
                    ->where('id_tienda', $tienda->id_tienda)
                    ->where('id_almacen', $configuracion->id_almacen)
                    ->where('id_articulo', $idArticulo)
                    ->where('estado', 'ACTIVA')->where('vence_en', '>', now())
                    ->sum('cantidad');
                $disponible = round((float) ($stock->stock_actual ?? 0) - $reservado, 4);
                if ($cantidad > $disponible) {
                    throw ValidationException::withMessages(['items' => 'No hay existencia suficiente para completar los productos seleccionados.']);
                }
            }

            foreach ($lineasNormalizadas as $linea) {
                $articulo = $articulos[$linea['id_articulo']];
                $cantidad = $linea['cantidad'];
                $varianteColor = $this->validarVariante($articulo, 'color', $linea['variante_color'], 'color');
                $varianteTalla = $this->validarVariante($articulo, 'tamaño', $linea['variante_talla'], 'talla');
                $precio = round((float) (($articulo->tarifa_publico > 0) ? $articulo->tarifa_publico : $articulo->precio) * $factor, 2);
                if ($factor !== 1.0 && $precio <= 0) {
                    throw ValidationException::withMessages(['items' => "El precio de {$articulo->nombre_articulo} no está disponible en esta moneda."]);
                }
                $lineaSubtotal = round($precio * $cantidad, 2);
                $subtotal += $lineaSubtotal;
                $preparadas[] = compact('articulo', 'cantidad', 'precio', 'lineaSubtotal', 'varianteColor', 'varianteTalla');
            }

            $costoDelivery = round(max(0, (float) ($datos['costo_delivery'] ?? 0)), 2);
            $igtf = app(ImpuestoIgtf::class)->pagos((int) $tienda->id_tienda, [(object) ['id_metodo' => $datos['id_metodo_pago'], 'cantidad' => $subtotal + $costoDelivery]], $subtotal + $costoDelivery);
            $pedido = PedidoWeb::create([
                'igtf_base' => $igtf['base'], 'igtf_porcentaje' => $igtf['porcentaje'], 'igtf_monto' => $igtf['monto'],
                'id_empresa' => $tienda->id_empresa,
                'id_tienda' => $tienda->id_tienda,
                'id_almacen' => $configuracion->id_almacen,
                'codigo' => 'WEB-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'token_publico' => (string) Str::uuid(),
                'estado' => 'PENDIENTE',
                'cliente_nombre' => trim($datos['cliente_nombre']),
                'cliente_documento' => $datos['cliente_documento'] ?: null,
                'cliente_telefono' => trim($datos['cliente_telefono']),
                'cliente_correo' => $datos['cliente_correo'] ?: null,
                'direccion_entrega' => $datos['direccion_entrega'] ?: null,
                'ubicacion_google_maps' => $datos['ubicacion_google_maps'] ?? null,
                'tipo_entrega' => $datos['tipo_entrega'],
                'id_zona_entrega' => $datos['id_zona_entrega'] ?? null,
                'zona_entrega_nombre' => $datos['zona_entrega_nombre'] ?? null,
                'costo_delivery' => $costoDelivery,
                'id_metodo_pago' => $datos['id_metodo_pago'],
                'metodo_pago_nombre' => $datos['metodo_pago_nombre'],
                'metodo_pago_datos' => $datos['metodo_pago_datos'] ?? null,
                'comprobante_path' => $datos['comprobante_path'] ?? null,
                'comprobante_nombre_original' => $datos['comprobante_nombre_original'] ?? null,
                'comprobante_mime' => $datos['comprobante_mime'] ?? null,
                'notas' => $datos['notas'] ?: null,
                'moneda' => $configuracion->moneda,
                'subtotal' => round($subtotal, 2),
                'total' => round($subtotal + $costoDelivery + $igtf['monto'], 2),
                'reserva_vence_en' => $vence,
            ]);

            foreach ($preparadas as $linea) {
                $detalle = $pedido->detalles()->create([
                    'id_articulo' => $linea['articulo']->id_articulo,
                    'nombre' => $linea['articulo']->nombre_articulo,
                    'variante_color' => $linea['varianteColor'],
                    'variante_talla' => $linea['varianteTalla'],
                    'precio_unitario' => $linea['precio'],
                    'cantidad' => $linea['cantidad'],
                    'subtotal' => $linea['lineaSubtotal'],
                ]);
            }
            foreach ($necesidades as $idArticulo => $cantidad) {
                $pedido->reservas()->create(['id_tienda' => $tienda->id_tienda, 'id_almacen' => $configuracion->id_almacen,
                    'id_articulo' => $idArticulo, 'cantidad' => $cantidad, 'estado' => 'ACTIVA', 'vence_en' => $vence]);
            }

            return $pedido->fresh(['detalles', 'tienda']);
        }, 3);
    }

    private function factorWeb(TiendasModel $tienda, TiendaWebConfiguracion $configuracion): ?float
    {
        $moneda = strtoupper($configuracion->moneda);
        return $this->precios->factor($tienda->moneda_catalogo ?: $moneda, $moneda);
    }

    private function validarVariante(ArticulosModel $articulo, string $campo, string $seleccion, string $etiqueta): ?string
    {
        $patron = $campo === 'color' ? '/\s*(?:[,;|]|\by\b)\s*/iu' : '/\s*[,;|]\s*/u';
        $opciones = collect(preg_split($patron, (string) $articulo->{$campo}, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($opcion) => trim($opcion))->filter()->unique(fn ($opcion) => mb_strtolower($opcion))->values();

        if ($opciones->isEmpty()) {
            return null;
        }

        if ($seleccion === '' && $opciones->count() === 1) {
            return $opciones->first();
        }

        if ($seleccion === '') {
            throw ValidationException::withMessages(['items' => "Selecciona {$etiqueta} para {$articulo->nombre_articulo}."]);
        }

        $coincidencia = $opciones->first(fn ($opcion) => mb_strtolower($opcion) === mb_strtolower($seleccion));
        if (! $coincidencia) {
            throw ValidationException::withMessages(['items' => "La opción de {$etiqueta} elegida para {$articulo->nombre_articulo} no es válida."]);
        }

        return $coincidencia;
    }

    public function confirmar(PedidoWeb $pedido, User $actor): PedidoWeb
    {
        return DB::transaction(function () use ($pedido, $actor) {
            $pedido = PedidoWeb::query()->whereKey($pedido->id)->lockForUpdate()->firstOrFail();
            if ($pedido->estado !== 'PENDIENTE') {
                throw ValidationException::withMessages(['pedido' => 'Solo los pedidos pendientes pueden confirmarse.']);
            }
            if ($pedido->reserva_vence_en->isPast()) {
                throw ValidationException::withMessages(['pedido' => 'La reserva del pedido venció. El cliente debe generar un pedido nuevo.']);
            }

            foreach ($pedido->detalles()->orderBy('id')->get() as $detalle) {
                $detalle->costo_unitario = app(CostoHistoricoVenta::class)->calcular($pedido, (int) $detalle->id_articulo);
                $detalle->tipo_articulo = ArticulosModel::where('id_tienda', $pedido->id_tienda)
                    ->whereKey($detalle->id_articulo)->value('tipo_articulo') ?: 'PRODUCTO';
                $detalle->save();
                if ($detalle->tipo_articulo === 'COMPUESTO') {
                    app(ProductosCompuestos::class)->descontar((int) $pedido->id_tienda, (int) $pedido->id_almacen, (int) $detalle->id_articulo, (float) $detalle->cantidad, 'WEB', (int) $pedido->id, (int) $detalle->id, (int) $actor->id, (int) $pedido->id);
                    continue;
                }
                if ($detalle->tipo_articulo === 'SERVICIO') {
                    continue;
                }
                $stock = DB::table('stock_almacenes')->where('id_almacen', $pedido->id_almacen)
                    ->where('id_articulo', $detalle->id_articulo)->lockForUpdate()->first();
                $anterior = round((float) ($stock->stock_actual ?? 0), 4);
                $cantidad = round((float) $detalle->cantidad, 4);
                if ($cantidad > $anterior) {
                    throw ValidationException::withMessages(['pedido' => "No hay existencia suficiente de {$detalle->nombre} para confirmar."]);
                }
                $nuevo = $anterior - $cantidad;
                DB::table('stock_almacenes')->where('id_almacen', $pedido->id_almacen)
                    ->where('id_articulo', $detalle->id_articulo)
                    ->update(['stock_actual' => $nuevo, 'updated_at' => now()]);
                MovimientoInventario::create([
                    'id_empresa' => $pedido->id_empresa, 'id_tienda' => $pedido->id_tienda,
                    'id_almacen' => $pedido->id_almacen, 'id_articulo' => $detalle->id_articulo,
                    'tipo' => 'PEDIDO_WEB', 'direccion' => 'SALIDA', 'cantidad' => $cantidad,
                    'stock_anterior' => $anterior, 'stock_nuevo' => $nuevo,
                    'origen_tipo' => 'PEDIDO_WEB', 'origen_id' => $pedido->id,
                    'origen_detalle_id' => $detalle->id,
                    'descripcion' => 'Confirmación del pedido web '.$pedido->codigo,
                    'creado_por' => $actor->id,
                ]);
            }

            app(GestionBancos::class)->porMetodo((int) $pedido->id_tienda, (int) $pedido->id_metodo_pago,
                (float) $pedido->total, $pedido->moneda_operacion ?: $pedido->moneda, $pedido->bcv_bs_por_usd,
                'PEDIDO_WEB', (int) $pedido->id, (int) $actor->id);
            ReservaInventario::where('pedido_web_id', $pedido->id)->where('estado', 'ACTIVA')
                ->update(['estado' => 'APLICADA', 'aplicada_en' => now(), 'updated_at' => now()]);
            $pedido->update(['estado' => 'CONFIRMADO', 'confirmado_en' => now(), 'gestionado_por' => $actor->id]);
            return $pedido->fresh(['detalles', 'reservas']);
        }, 3);
    }

    public function cancelar(PedidoWeb $pedido, User $actor): PedidoWeb
    {
        return DB::transaction(function () use ($pedido, $actor) {
            $pedido = PedidoWeb::query()->whereKey($pedido->id)->lockForUpdate()->firstOrFail();
            if (in_array($pedido->estado, ['CANCELADO', 'DESPACHADO'], true)) {
                throw ValidationException::withMessages(['pedido' => 'Este pedido ya no puede cancelarse.']);
            }

            if (in_array($pedido->estado, ['CONFIRMADO', 'PREPARANDO', 'LISTO'], true)) {
                app(GestionBancos::class)->reversarOrigen((int) $pedido->id_tienda, 'PEDIDO_WEB', (int) $pedido->id, (int) $actor->id);
                foreach ($pedido->detalles()->orderBy('id')->get() as $detalle) {
                    if ($detalle->tipo_articulo === 'COMPUESTO') {
                        app(ProductosCompuestos::class)->restaurar((int) $pedido->id_tienda, 'WEB', (int) $pedido->id, (int) $detalle->id, (int) $actor->id);
                        continue;
                    }
                    if ($detalle->tipo_articulo === 'SERVICIO') {
                        continue;
                    }
                    $stock = DB::table('stock_almacenes')->where('id_almacen', $pedido->id_almacen)
                        ->where('id_articulo', $detalle->id_articulo)->lockForUpdate()->first();
                    $anterior = round((float) ($stock->stock_actual ?? 0), 4);
                    $nuevo = $anterior + round((float) $detalle->cantidad, 4);
                    DB::table('stock_almacenes')->updateOrInsert(
                        ['id_almacen' => $pedido->id_almacen, 'id_articulo' => $detalle->id_articulo],
                        ['stock_actual' => $nuevo, 'creado_por' => $actor->id, 'fecha_creacion' => now(), 'created_at' => now(), 'updated_at' => now()]
                    );
                    MovimientoInventario::create([
                        'id_empresa' => $pedido->id_empresa, 'id_tienda' => $pedido->id_tienda,
                        'id_almacen' => $pedido->id_almacen, 'id_articulo' => $detalle->id_articulo,
                        'tipo' => 'ANULACION_PEDIDO_WEB', 'direccion' => 'ENTRADA', 'cantidad' => $detalle->cantidad,
                        'stock_anterior' => $anterior, 'stock_nuevo' => $nuevo,
                        'origen_tipo' => 'ANULACION_PEDIDO_WEB', 'origen_id' => $pedido->id,
                        'origen_detalle_id' => $detalle->id,
                        'descripcion' => 'Anulación del pedido web '.$pedido->codigo,
                        'creado_por' => $actor->id,
                    ]);
                }
            }

            ReservaInventario::where('pedido_web_id', $pedido->id)->whereIn('estado', ['ACTIVA', 'APLICADA'])
                ->update(['estado' => 'LIBERADA', 'updated_at' => now()]);
            $pedido->update(['estado' => 'CANCELADO', 'cancelado_en' => now(), 'gestionado_por' => $actor->id]);
            return $pedido->fresh();
        }, 3);
    }
}
