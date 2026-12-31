<?php

namespace App\Services;

use App\Models\ArticulosModel;
use App\Models\MovimientoInventario;
use App\Models\TiendasModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductosCompuestos
{
    public function guardar(ArticulosModel $producto, array $componentes): void
    {
        DB::transaction(function () use ($producto, $componentes) {
            $actual = ArticulosModel::where('id_tienda', $producto->id_tienda)->lockForUpdate()->findOrFail($producto->getKey());
            $this->guardarReceta($actual, $componentes);
        }, 3);
    }

    private function guardarReceta(ArticulosModel $producto, array $componentes): void
    {
        $antes = DB::table('componentes_productos')->where('id_tienda', $producto->id_tienda)->where('id_compuesto', $producto->getKey())->pluck('cantidad', 'id_componente')->map(fn ($n) => round((float) $n,4))->all();
        $despues = $producto->tipo_articulo === 'COMPUESTO' ? collect($componentes)->mapWithKeys(fn ($c) => [(int) ($c['id_articulo'] ?? 0) => round((float) ($c['cantidad'] ?? 0),4)])->all() : [];
        ksort($antes); ksort($despues);
        if ($antes !== $despues && DB::table('pedidos_web_detalles as d')->join('pedidos_web as p', 'p.id', '=', 'd.pedido_web_id')->where('d.id_articulo', $producto->getKey())->where('p.estado', 'PENDIENTE')->where('p.reserva_vence_en', '>', now())->exists()) {
            $this->error('Confirma o cancela los pedidos pendientes antes de cambiar la composición o el tipo de este kit.');
        }
        if ($producto->tipo_articulo !== 'COMPUESTO') {
            DB::table('componentes_productos')->where('id_compuesto', $producto->getKey())->delete();
            return;
        }
        if (!$componentes || count($componentes) > 100) $this->error('Agrega entre 1 y 100 componentes.');
        $ids = [];
        foreach ($componentes as $c) {
            $id = (int) ($c['id_articulo'] ?? 0); $cantidad = round((float) ($c['cantidad'] ?? 0), 4);
            if (in_array($id, $ids, true) || $id === (int) $producto->getKey() || !is_finite($cantidad) || $cantidad <= 0
                || !ArticulosModel::where('id_tienda', $producto->id_tienda)->whereKey($id)->where('tipo_articulo', 'PRODUCTO')->exists()) {
                $this->error('Selecciona productos físicos distintos de esta sucursal y cantidades mayores que cero. No se admiten kits anidados.');
            }
            $ids[] = $id;
        }
        DB::table('componentes_productos')->where('id_compuesto', $producto->getKey())->delete();
        foreach ($componentes as $c) DB::table('componentes_productos')->insert(['id_tienda' => $producto->id_tienda, 'id_compuesto' => $producto->getKey(), 'id_componente' => $c['id_articulo'], 'cantidad' => round((float) $c['cantidad'], 4), 'created_at' => now(), 'updated_at' => now()]);
        $producto->update(['precio_compra' => $this->costo((int) $producto->getKey(), (int) $producto->id_tienda)]);
    }

    public function costo(int $id, int $tienda): ?float
    {
        $partes = DB::table('componentes_productos as c')->join('articulos as a', 'a.id_articulo', '=', 'c.id_componente')
            ->where('c.id_compuesto', $id)->where('c.id_tienda', $tienda)->where('a.id_tienda', $tienda)->get(['c.cantidad', 'a.precio_compra']);
        return $partes->isEmpty() ? null : round($partes->sum(fn ($p) => (float) $p->cantidad * (float) $p->precio_compra), 6);
    }

    /** Expresión correlacionada para el catálogo. El stock de un kit es virtual. */
    public function sqlDisponible(int $tienda, ?int $almacen = null, bool $reservas = true): string
    {
        $fecha = DB::getPdo()->quote(now()->format('Y-m-d H:i:s'));
        $reserva = $reservas ? "COALESCE((SELECT SUM(r.cantidad) FROM reservas_inventario r WHERE r.id_articulo = c.id_componente AND r.id_almacen = al.id_almacen AND r.id_tienda = $tienda AND r.estado = 'ACTIVA' AND r.vence_en > $fecha), 0)" : '0';
        $filtro = $almacen ? ' AND al.id_almacen = '.(int) $almacen : '';
        $cantidad = "CASE WHEN COALESCE(s.stock_actual,0) - $reserva > 0 AND p.activo = 'SI' THEN (COALESCE(s.stock_actual,0) - $reserva) * 1.0 / c.cantidad ELSE 0 END";
        $entero = DB::getDriverName() === 'sqlite' ? "CAST(($cantidad) AS INTEGER)" : "FLOOR($cantidad)";
        return "COALESCE((SELECT SUM(COALESCE((SELECT MIN($entero) FROM componentes_productos c JOIN articulos p ON p.id_articulo = c.id_componente AND p.id_tienda = $tienda LEFT JOIN stock_almacenes s ON s.id_articulo = c.id_componente AND s.id_almacen = al.id_almacen WHERE c.id_compuesto = a.id_articulo AND c.id_tienda = $tienda),0)) FROM almacenes al WHERE al.id_tienda = $tienda $filtro),0)";
    }

    /** Demanda consolidada: impide sobreventa cuando varios kits comparten piezas. */
    public function necesidades(int $tienda, iterable $cantidades): array
    {
        $demanda = [];
        foreach ($cantidades as $id => $cantidad) {
            $p = ArticulosModel::where('id_tienda', $tienda)->lockForUpdate()->findOrFail($id);
            if ($p->activo !== 'SI') $this->error('Uno de los productos está inactivo.');
            if ($p->tipo_articulo === 'SERVICIO') continue;
            $partes = $p->tipo_articulo === 'COMPUESTO'
                ? DB::table('componentes_productos')->where('id_tienda', $tienda)->where('id_compuesto', $id)->pluck('cantidad', 'id_componente')->all() : [$id => 1];
            if (!$partes) $this->error('El producto compuesto no tiene componentes configurados.');
            foreach ($partes as $componente => $unidades) $demanda[$componente] = round(($demanda[$componente] ?? 0) + $cantidad * $unidades, 4);
        }
        ksort($demanda);
        return $demanda;
    }

    public function descontar(int $tienda, int $almacen, int $producto, float $cantidad, string $origen, int $origenId, int $detalle, int $actor, ?int $pedidoReserva = null): void
    {
        $empresa = TiendasModel::findOrFail($tienda)->id_empresa;
        foreach ($this->necesidades($tienda, [$producto => $cantidad]) as $id => $unidades) {
            $p = ArticulosModel::where('id_tienda', $tienda)->whereKey($id)->firstOrFail();
            if ($p->activo !== 'SI') $this->error('Uno de los componentes está inactivo.');
            $stock = DB::table('stock_almacenes')->where('id_almacen', $almacen)->where('id_articulo', $id)->lockForUpdate()->first();
            $anterior = round((float) ($stock->stock_actual ?? 0), 4); $nuevo = round($anterior - $unidades, 4);
            $reservado = DB::table('reservas_inventario')->where('id_tienda', $tienda)->where('id_almacen', $almacen)->where('id_articulo', $id)
                ->where('estado', 'ACTIVA')->where('vence_en', '>', now())->when($pedidoReserva, fn ($q) => $q->where('pedido_web_id', '!=', $pedidoReserva))->sum('cantidad');
            if ($nuevo < round((float) $reservado, 4)) $this->error('No hay componentes disponibles para completar la venta.');
            DB::table('stock_almacenes')->where('id_almacen', $almacen)->where('id_articulo', $id)->update(['stock_actual' => $nuevo, 'updated_at' => now()]);
            $consumoId = DB::table('consumos_compuestos')->insertGetId(['id_tienda' => $tienda, 'id_almacen' => $almacen, 'id_compuesto' => $producto, 'id_componente' => $id, 'cantidad' => $unidades, 'origen_tipo' => $origen, 'origen_id' => $origenId, 'detalle_id' => $detalle, 'restaurado' => false, 'creado_por' => $actor, 'created_at' => now(), 'updated_at' => now()]);
            MovimientoInventario::create(['id_empresa' => $empresa, 'id_tienda' => $tienda, 'id_almacen' => $almacen, 'id_articulo' => $id, 'tipo' => 'VENTA_COMPUESTO', 'direccion' => 'SALIDA', 'cantidad' => $unidades, 'stock_anterior' => $anterior, 'stock_nuevo' => $nuevo, 'origen_tipo' => 'KIT_'.$origen, 'origen_id' => $origenId, 'origen_detalle_id' => $consumoId, 'descripcion' => 'Componente del kit #'.$producto, 'creado_por' => $actor]);
        }
    }

    public function restaurar(int $tienda, string $origen, int $origenId, int $detalle, int $actor): void
    {
        foreach (DB::table('consumos_compuestos')->where('id_tienda', $tienda)->where('origen_tipo', $origen)->where('origen_id', $origenId)->where('detalle_id', $detalle)->where('restaurado', false)->orderBy('id_componente')->lockForUpdate()->get() as $c) {
            $stock = DB::table('stock_almacenes')->where('id_almacen', $c->id_almacen)->where('id_articulo', $c->id_componente)->lockForUpdate()->first();
            $anterior = (float) ($stock->stock_actual ?? 0); $nuevo = round($anterior + $c->cantidad, 4);
            DB::table('stock_almacenes')->updateOrInsert(['id_almacen' => $c->id_almacen, 'id_articulo' => $c->id_componente], ['stock_actual' => $nuevo, 'creado_por' => $actor, 'fecha_creacion' => now(), 'updated_at' => now()]);
            MovimientoInventario::create(['id_empresa' => TiendasModel::findOrFail($tienda)->id_empresa, 'id_tienda' => $tienda, 'id_almacen' => $c->id_almacen, 'id_articulo' => $c->id_componente, 'tipo' => 'ANULACION_COMPUESTO', 'direccion' => 'ENTRADA', 'cantidad' => $c->cantidad, 'stock_anterior' => $anterior, 'stock_nuevo' => $nuevo, 'origen_tipo' => 'REV_KIT_'.$origen, 'origen_id' => $origenId, 'origen_detalle_id' => $c->id, 'descripcion' => 'Devolución de componentes originales', 'creado_por' => $actor]);
            DB::table('consumos_compuestos')->where('id', $c->id)->update(['restaurado' => true, 'updated_at' => now()]);
        }
    }

    private function error(string $texto): never { throw ValidationException::withMessages(['componentes' => $texto]); }
}
