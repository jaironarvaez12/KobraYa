<?php

namespace App\Services;

use App\Models\{ComandaRestaurante, RestauranteMesa, TiendasModel, VentaEnEspera};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ComandasRestaurante
{
    public function enviar(VentaEnEspera $cuenta, int $version, string $clave, int $actor): array
    {
        return DB::transaction(function () use ($cuenta, $version, $clave, $actor) {
            TiendasModel::whereKey($cuenta->id_tienda)->lockForUpdate()->firstOrFail();
            $mesa = RestauranteMesa::whereKey($cuenta->mesa_id)->lockForUpdate()->firstOrFail();
            $cuenta = VentaEnEspera::whereKey($cuenta->id)->lockForUpdate()->firstOrFail();
            $anterior = ComandaRestaurante::where('clave_envio', $clave)->first();
            if ($anterior) {
                if ((int) $anterior->id_tienda !== (int) $cuenta->id_tienda || (int) $anterior->cuenta_id !== $cuenta->id) {
                    throw ValidationException::withMessages(['comanda' => 'La referencia de envío ya está en uso. Recarga la cuenta.']);
                }
                return ['comanda' => $anterior, 'version' => $cuenta->version, 'creada' => false];
            }
            app(GestionRestaurante::class)->habilitado((int) $cuenta->id_tienda);
            if ($cuenta->estado !== 'PENDIENTE' || (int) $mesa->cuenta_abierta_id !== $cuenta->id || $cuenta->version !== $version) {
                throw ValidationException::withMessages(['comanda' => 'La cuenta cambió o fue cerrada. Recarga la mesa antes de enviar.']);
            }
            $historial = ComandaRestaurante::where('cuenta_id', $cuenta->id)->orderBy('id')->get();
            $actual = $this->agrupar($cuenta->articulos);
            if ($historial->isEmpty() && $actual === []) {
                throw ValidationException::withMessages(['comanda' => 'Agrega al menos un producto antes de enviar a cocina.']);
            }
            $enviado = $this->enviado($historial);
            $lineas = [];
            foreach (array_unique([...array_keys($actual), ...array_keys($enviado)]) as $claveLinea) {
                $item = $actual[$claveLinea] ?? $enviado[$claveLinea];
                $diferencia = round(($actual[$claveLinea]['cantidad'] ?? 0) - ($enviado[$claveLinea]['cantidad'] ?? 0), 4);
                if ($diferencia != 0) $lineas[] = [...$item, 'cantidad' => $diferencia, 'accion' => $diferencia > 0 ? 'AGREGAR' : 'RETIRAR'];
            }
            $nota = trim((string) $cuenta->nota_mesa);
            $notaCambio = $historial->isNotEmpty() && $nota !== trim((string) $historial->last()->nota_mesa);
            if ($lineas === [] && !$notaCambio) return ['comanda' => null, 'version' => $cuenta->version, 'creada' => false];
            $comanda = ComandaRestaurante::create([
                'id_tienda' => $cuenta->id_tienda, 'cuenta_id' => $cuenta->id, 'clave_envio' => $clave,
                'mesa' => $mesa->nombre, 'zona' => $mesa->zona, 'lineas' => $lineas, 'nota_mesa' => $nota ?: null,
                'tipo' => $historial->isEmpty() ? 'CONSUMO' : 'CAMBIO', 'estado' => 'PENDIENTE', 'creado_por' => $actor,
            ]);
            $cuenta->update(['version' => $cuenta->version + 1]);
            return ['comanda' => $comanda, 'version' => $cuenta->version, 'creada' => true];
        }, 3);
    }

    /** Runs within the account cancellation transaction, under its store and table locks. */
    public function cancelarCuenta(VentaEnEspera $cuenta, int $actor): void
    {
        $historial = ComandaRestaurante::where('cuenta_id', $cuenta->id)->orderBy('id')->get();
        if ($historial->isEmpty()) return;
        $lineas = collect($this->enviado($historial))->filter(fn ($i) => $i['cantidad'] > 0)
            ->map(fn ($i) => [...$i, 'cantidad' => -$i['cantidad'], 'accion' => 'RETIRAR'])->values()->all();
        ComandaRestaurante::where('cuenta_id', $cuenta->id)->whereIn('estado', ['PENDIENTE', 'PREPARANDO', 'LISTA'])
            ->update(['estado' => 'ANULADA', 'actualizado_por' => $actor, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
        ComandaRestaurante::create([
            'id_tienda' => $cuenta->id_tienda, 'cuenta_id' => $cuenta->id, 'clave_envio' => (string) Str::uuid(),
            'mesa' => $cuenta->nombre, 'zona' => $cuenta->mesa->zona, 'tipo' => 'CANCELACION', 'estado' => 'PENDIENTE',
            'lineas' => $lineas, 'nota_mesa' => 'Cuenta anulada. Detener la preparación y confirmar recepción del aviso.', 'creado_por' => $actor,
        ]);
    }

    public function cambiarEstado(ComandaRestaurante $comanda, string $estado, int $version, int $actor): void
    {
        DB::transaction(function () use ($comanda, $estado, $version, $actor) {
            // Match account/POS lock order so a late kitchen action cannot resurrect an annulled order.
            TiendasModel::whereKey($comanda->id_tienda)->lockForUpdate()->firstOrFail();
            $comanda = ComandaRestaurante::whereKey($comanda->id)->lockForUpdate()->firstOrFail();
            $siguiente = $comanda->tipo === 'CANCELACION' ? ['PENDIENTE' => 'ENTREGADA']
                : ['PENDIENTE' => 'PREPARANDO', 'PREPARANDO' => 'LISTA', 'LISTA' => 'ENTREGADA'];
            if ($version !== $comanda->version || ($siguiente[$comanda->estado] ?? null) !== $estado) {
                throw ValidationException::withMessages(['comanda' => 'La comanda cambió. Actualiza la cocina antes de continuar.']);
            }
            $comanda->update(['estado' => $estado, 'version' => $version + 1, 'actualizado_por' => $actor]);
        });
    }

    private function agrupar(array $articulos): array
    {
        $resultado = [];
        foreach ($articulos as $i) {
            $nota = trim((string) ($i['nota'] ?? ''));
            $clave = json_encode([(int) $i['id_articulo'], $nota], JSON_UNESCAPED_UNICODE);
            $resultado[$clave] ??= ['id_articulo' => (int) $i['id_articulo'], 'nombre' => $i['nombre_articulo'] ?? $i['nombre'], 'nota' => $nota, 'cantidad' => 0];
            $resultado[$clave]['cantidad'] = round($resultado[$clave]['cantidad'] + (float) $i['cantidad'], 4);
        }
        return $resultado;
    }
    private function enviado($historial): array
    {
        return $this->agrupar($historial->where('tipo', '!=', 'CANCELACION')->flatMap(fn ($c) => $c->lineas)->all());
    }
}
