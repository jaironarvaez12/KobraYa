<?php

namespace App\Services;

use App\Models\{AlmacenesModel, ArticulosModel, ClientesModel, ConfiguracionOperativa, RestauranteMesa, TiendasModel, VentaEnEspera};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionRestaurante
{
    public function habilitado(int $tiendaId): void
    {
        $empresa = TiendasModel::whereKey($tiendaId)->value('id_empresa');
        abort_unless(ConfiguracionOperativa::paraEmpresa((int) $empresa)->modo_ventas === 'RESTAURANTE', 409, 'Activa Restaurante y mesas en Configuración → Flujo operativo.');
    }

    public function abrir(RestauranteMesa $mesa, array $datos, int $actor): VentaEnEspera
    {
        return DB::transaction(function () use ($mesa, $datos, $actor) {
            // Same store lock order as the POS, then table, then account.
            $tienda = TiendasModel::whereKey($mesa->id_tienda)->lockForUpdate()->firstOrFail();
            $this->habilitado((int) $tienda->id_tienda);
            $mesa = RestauranteMesa::whereKey($mesa->id)->lockForUpdate()->firstOrFail();
            if (!$mesa->activa || $mesa->cuenta_abierta_id) {
                throw ValidationException::withMessages(['mesa' => 'Esta mesa ya está ocupada o no está disponible. Actualiza el panel.']);
            }
            $modo = $datos['cliente_modo'] ?? (!empty($datos['id_cliente']) ? 'REGISTRADO' : 'OCASIONAL');
            $nombre = trim($datos['cliente_nombre'] ?? '');
            $datos['id_cliente'] = $modo === 'REGISTRADO' ? ($datos['id_cliente'] ?? null) : null;
            $this->validarMaestros((int) $tienda->id_tienda, $datos, $modo !== 'REGISTRADO');
            if ($modo === 'NUEVO') {
                if ($nombre === '') throw ValidationException::withMessages(['cliente_nombre' => 'Escribe el nombre del cliente.']);
                $datos['id_cliente'] = $this->crearCliente((int) $tienda->id_tienda, $nombre, $actor)->id_cliente;
            }
            $cuenta = VentaEnEspera::create([
                'id_empresa' => $tienda->id_empresa, 'id_tienda' => $tienda->id_tienda,
                'id_cliente' => $datos['id_cliente'], 'id_almacen' => $datos['id_almacen'],
                'cliente_ocasional' => $modo === 'OCASIONAL' ? ($nombre ?: null) : null,
                'mesa_id' => $mesa->id, 'nombre' => $mesa->nombre, 'comensales' => $datos['comensales'],
                'nota_mesa' => $datos['nota_mesa'] ?? null, 'articulos' => [], 'totales' => ['total' => 0],
                'moneda_mesa' => app(PreciosCatalogo::class)->principal((int) $tienda->id_tienda),
                'estado' => 'PENDIENTE', 'creado_por' => $actor,
            ]);
            $mesa->update(['cuenta_abierta_id' => $cuenta->id]);
            return $cuenta;
        }, 3);
    }

    public function guardar(VentaEnEspera $cuenta, array $datos): VentaEnEspera
    {
        return DB::transaction(function () use ($cuenta, $datos) {
            TiendasModel::whereKey($cuenta->id_tienda)->lockForUpdate()->firstOrFail();
            $this->habilitado((int) $cuenta->id_tienda);
            $mesa = RestauranteMesa::whereKey($cuenta->mesa_id)->lockForUpdate()->firstOrFail();
            $cuenta = VentaEnEspera::whereKey($cuenta->id)->lockForUpdate()->firstOrFail();
            $this->validarAbierta($mesa, $cuenta, (int) $datos['version']);
            $datos['id_cliente'] = !empty($datos['id_cliente']) ? (int) $datos['id_cliente'] : null;
            $this->validarMaestros((int) $cuenta->id_tienda, $datos, $cuenta->id_cliente === null);
            $precios = app(PreciosCatalogo::class);
            $moneda = $precios->principal((int) $cuenta->id_tienda);
            $factor = $precios->paraOperacion((int) $cuenta->id_tienda, $moneda);
            $items = collect($datos['articulos']);
            $catalogo = ArticulosModel::where('id_tienda', $cuenta->id_tienda)->where('activo', 'SI')
                ->whereIn('id_articulo', $items->pluck('id_articulo'))->get()->keyBy('id_articulo');
            if ($catalogo->count() !== $items->pluck('id_articulo')->unique()->count()) {
                throw ValidationException::withMessages(['articulos' => 'Revisa los productos: deben estar activos y pertenecer a esta sucursal.']);
            }
            $articulos = $items->map(function ($item) use ($catalogo, $factor) {
                $p = $catalogo->get((int) $item['id_articulo']);
                $precio = round((float) $p->precio * $factor, 2);
                return ['id_articulo' => $p->id_articulo, 'nombre_articulo' => $p->nombre_articulo,
                    'linea_id' => $item['linea_id'] ?? (string) \Illuminate\Support\Str::uuid(),
                    'nota' => trim((string) ($item['nota'] ?? '')),
                    'precio' => $precio, 'cantidad' => round((float) $item['cantidad'], 4),
                    'total' => round($precio * (float) $item['cantidad'], 2), 'tipo_articulo' => $p->tipo_articulo];
            });
            $t = $datos['totales'];
            $subtotal = round($articulos->sum('total'), 2);
            $descuento = round($t['descuento_tipo'] === 'porcentaje' ? $subtotal * $t['descuento'] / 100 : $t['descuento'], 2);
            if ($descuento > $subtotal) throw ValidationException::withMessages(['totales' => 'El descuento supera el consumo.']);
            $iva = round(($subtotal - $descuento) * $t['impuesto_pct'] / 100, 2);
            $cuenta->update([
                'id_cliente' => $datos['id_cliente'], 'id_almacen' => $datos['id_almacen'],
                'cliente_ocasional' => $datos['id_cliente'] ? null : $cuenta->cliente_ocasional,
                'articulos' => $articulos->all(), 'totales' => [...$t, 'subtotal' => $subtotal,
                    'total' => round($subtotal - $descuento + $iva + $t['envio'], 2)],
                'comensales' => $datos['comensales'], 'nota_mesa' => $datos['nota_mesa'] ?? null,
                'moneda_mesa' => $moneda, 'version' => $cuenta->version + 1,
            ]);
            return $cuenta;
        });
    }

    public function cancelar(VentaEnEspera $cuenta, int $version, int $actor): void
    {
        DB::transaction(function () use ($cuenta, $version, $actor) {
            TiendasModel::whereKey($cuenta->id_tienda)->lockForUpdate()->firstOrFail();
            $mesa = RestauranteMesa::whereKey($cuenta->mesa_id)->lockForUpdate()->firstOrFail();
            $cuenta = VentaEnEspera::whereKey($cuenta->id)->lockForUpdate()->firstOrFail();
            $this->validarAbierta($mesa, $cuenta, $version);
            app(ComandasRestaurante::class)->cancelarCuenta($cuenta, $actor);
            $cuenta->update(['estado' => 'CANCELADA', 'cerrada_at' => now(), 'version' => $cuenta->version + 1]);
            $mesa->update(['cuenta_abierta_id' => null]);
        });
    }

    // Called inside the POS transaction before any financial or inventory writes.
    public function prepararCobro(VentaEnEspera $cuenta, array $articulos, int $version, int $cliente, int $almacen): VentaEnEspera
    {
        $this->habilitado((int) $cuenta->id_tienda);
        $mesa = RestauranteMesa::whereKey($cuenta->mesa_id)->where('id_tienda', $cuenta->id_tienda)->lockForUpdate()->firstOrFail();
        $cuenta = VentaEnEspera::whereKey($cuenta->id)->lockForUpdate()->firstOrFail();
        $this->validarAbierta($mesa, $cuenta, $version);
        $normalizar = fn ($items) => collect($items)->map(fn ($i) => json_encode([
            (int) data_get($i, 'id_articulo'), round((float) data_get($i, 'cantidad'), 4), trim((string) data_get($i, 'nota', '')),
        ]))->sort()->values()->all();
        if ($cliente !== (int) $cuenta->id_cliente || $almacen !== (int) $cuenta->id_almacen
            || $normalizar($articulos) !== $normalizar($cuenta->articulos)) {
            throw ValidationException::withMessages(['mesa' => 'Guarda el consumo de la mesa antes de cobrar.']);
        }
        return $cuenta;
    }

    public function completar(VentaEnEspera $cuenta, int $ventaId): void
    {
        $cuenta->update(['estado' => 'COMPLETADA', 'venta_mesa_id' => $ventaId, 'cerrada_at' => now(), 'version' => $cuenta->version + 1]);
        RestauranteMesa::whereKey($cuenta->mesa_id)->where('cuenta_abierta_id', $cuenta->id)->update(['cuenta_abierta_id' => null]);
    }

    private function validarAbierta(RestauranteMesa $mesa, VentaEnEspera $cuenta, int $version): void
    {
        if ($cuenta->estado !== 'PENDIENTE' || (int) $mesa->cuenta_abierta_id !== $cuenta->id || $cuenta->version !== $version) {
            throw ValidationException::withMessages(['mesa' => 'La cuenta cambió o ya fue cerrada. Recarga la mesa antes de continuar.']);
        }
    }

    public function clienteMostrador(int $tienda, int $actor): ClientesModel
    {
        // Called under the branch lock in the POS transaction; reuse one generic customer.
        return ClientesModel::where('id_tienda', $tienda)->where('nombre_cliente', 'Consumidor final')->where('activo', 'SI')->first()
            ?? $this->crearCliente($tienda, 'Consumidor final', $actor);
    }

    private function crearCliente(int $tienda, string $nombre, int $actor): ClientesModel
    {
        $ultimo = ClientesModel::orderByDesc('id_cliente')->lockForUpdate()->first();
        return ClientesModel::create([
            'id_cliente' => ((int) $ultimo?->id_cliente) + 1, 'id_tienda' => $tienda,
            'nombre_cliente' => $nombre, 'direccion' => '', 'activo' => 'SI',
            'creado_por' => $actor, 'fecha_creacion' => now(),
        ]);
    }

    private function validarMaestros(int $tienda, array $datos, bool $permitirOcasional = false): void
    {
        if (!($permitirOcasional && empty($datos['id_cliente']))) {
            abort_unless(ClientesModel::where('id_tienda', $tienda)->where('activo', 'SI')->whereKey($datos['id_cliente'] ?? 0)->exists(), 422);
        }
        abort_unless(AlmacenesModel::where('id_tienda', $tienda)->whereKey($datos['id_almacen'])->exists(), 422);
    }
}
