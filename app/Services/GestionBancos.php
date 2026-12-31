<?php

namespace App\Services;

use App\Models\CuentaBancaria;
use App\Models\Metodos_PagosModel;
use App\Models\MovimientoBancario;
use App\Models\TiendasModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GestionBancos
{
    public function tipo(?Metodos_PagosModel $metodo): string
    {
        if ($metodo?->cuenta_bancaria_id) {
            return 'BANCO';
        }
        $tipo = $metodo?->datos_configurados['tipo'] ?? '';
        $nombre = Str::ascii(mb_strtoupper($metodo?->nombre_metodo ?? ''));
        if ($tipo === 'EFECTIVO' || preg_match('/EFECTIVO|\bCASH\b/', $nombre)) {
            return 'EFECTIVO';
        }
        return in_array($tipo, ['TRANSFERENCIA', 'PAGO_MOVIL', 'ZELLE', 'TARJETA'], true)
            || preg_match('/TARJETA|DEBITO|CREDITO|TRANSFER|MOVIL|ZELLE|\bPOS\b|\bTPV\b/', $nombre) ? 'BANCO' : 'OTRO';
    }

    public function prepararPago(Model $pago, int $tiendaId): void
    {
        if ((float) ($pago->cantidad ?? 0) < 0) {
            throw ValidationException::withMessages(['cantidad' => 'El pago no puede tener un monto negativo.']);
        }
        $metodo = Metodos_PagosModel::where('id_tienda', $tiendaId)->findOrFail($pago->id_metodo);
        $pago->tipo_cobro = $this->tipo($metodo);
        $pago->cuenta_bancaria_id = $metodo->cuenta_bancaria_id;
    }

    public function porMetodo(int $tiendaId, int $metodoId, float $monto, string $moneda, ?float $bcv, string $origen, int $origenId, int $actor, string $direccion = 'ENTRADA'): ?MovimientoBancario
    {
        $metodo = Metodos_PagosModel::where('id_tienda', $tiendaId)->findOrFail($metodoId);
        return $this->porCuenta($tiendaId, $metodo->cuenta_bancaria_id, $monto, $moneda, $bcv, $origen, $origenId, $actor, $direccion);
    }

    public function porCuenta(int $tiendaId, ?int $cuentaId, float $monto, string $moneda, ?float $bcv, string $origen, int $origenId, int $actor, string $direccion = 'ENTRADA'): ?MovimientoBancario
    {
        if (!$cuentaId || $monto <= 0) {
            return null;
        }
        return DB::transaction(function () use ($tiendaId, $cuentaId, $monto, $moneda, $bcv, $origen, $origenId, $actor, $direccion) {
            $cuenta = CuentaBancaria::where('id_tienda', $tiendaId)->lockForUpdate()->findOrFail($cuentaId);
            $convertido = $monto;
            if ($cuenta->moneda !== $moneda) {
                if (!in_array($moneda, ['USD', 'VES'], true) || !in_array($cuenta->moneda, ['USD', 'VES'], true) || !($bcv > 0)) {
                    throw ValidationException::withMessages(['cuenta_bancaria_id' => 'La moneda de la cuenta no coincide con el pago y no hay una tasa válida para convertirlo.']);
                }
                $convertido = $moneda === 'USD' ? $monto * $bcv : $monto / $bcv;
            }
            return $this->asentar($cuenta, [
                'tipo' => $direccion === 'ENTRADA' ? 'COBRO' : 'PAGO', 'direccion' => $direccion, 'monto' => round($convertido, 2),
                'moneda_origen' => $moneda, 'monto_origen' => $monto, 'tasa_aplicada' => $monto > 0 ? $convertido / $monto : 1,
                'origen_tipo' => $origen, 'origen_id' => $origenId,
                'descripcion' => $this->descripcion($tiendaId, $origen, $origenId),
                'clave_idempotencia' => $origen.':'.$origenId, 'creado_por' => $actor,
            ]);
        });
    }

    public function manual(CuentaBancaria $cuenta, array $datos, int $actor): MovimientoBancario
    {
        return DB::transaction(function () use ($cuenta, $datos, $actor) {
            $cuenta = CuentaBancaria::lockForUpdate()->findOrFail($cuenta->id);
            $clave = 'MANUAL:'.$datos['clave_idempotencia'];
            if (MovimientoBancario::where('clave_idempotencia', $clave)->exists()) {
                throw ValidationException::withMessages(['monto' => 'Esta operación ya fue registrada.']);
            }
            return $this->asentar($cuenta, [...$datos, 'direccion' => $datos['tipo'] === 'RETIRO' ? 'SALIDA' : 'ENTRADA',
                'clave_idempotencia' => $clave, 'creado_por' => $actor]);
        });
    }

    public function transferir(CuentaBancaria $origen, CuentaBancaria $destino, array $datos, int $actor): void
    {
        if ($origen->id === $destino->id || $origen->id_tienda !== $destino->id_tienda || $origen->id_empresa !== $destino->id_empresa) {
            throw ValidationException::withMessages(['destino_id' => 'Selecciona otra cuenta de la misma sucursal.']);
        }
        DB::transaction(function () use ($origen, $destino, $datos, $actor) {
            $cuentas = CuentaBancaria::whereIn('id', [$origen->id, $destino->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $origen = $cuentas[$origen->id];
            $destino = $cuentas[$destino->id];
            $monto = round((float) $datos['monto'], 2);
            $recibido = $origen->moneda === $destino->moneda ? $monto : round((float) ($datos['monto_destino'] ?? 0), 2);
            if ($recibido <= 0) {
                throw ValidationException::withMessages(['monto_destino' => 'Indica cuánto recibió la cuenta de destino en su moneda.']);
            }
            $clave = 'TRANSFERENCIA:'.$datos['clave_idempotencia'];
            if (MovimientoBancario::where('clave_idempotencia', $clave.':S')->exists()) {
                throw ValidationException::withMessages(['monto' => 'Esta transferencia ya fue registrada.']);
            }
            $base = ['tipo' => 'TRANSFERENCIA', 'transferencia_id' => (string) Str::uuid(), 'creado_por' => $actor,
                'referencia' => $datos['referencia'] ?? null, 'descripcion' => $datos['descripcion'],
                'moneda_origen' => $origen->moneda, 'monto_origen' => $monto, 'tasa_aplicada' => $recibido / $monto];
            $this->asentar($origen, [...$base, 'direccion' => 'SALIDA', 'monto' => $monto, 'clave_idempotencia' => $clave.':S']);
            $this->asentar($destino, [...$base, 'direccion' => 'ENTRADA', 'monto' => $recibido, 'clave_idempotencia' => $clave.':E']);
        });
    }

    public function reversarOrigen(int $tiendaId, string $origen, int $origenId, int $actor): void
    {
        $movimientos = MovimientoBancario::where('id_tienda', $tiendaId)->where('origen_tipo', $origen)->where('origen_id', $origenId)->get();
        foreach ($movimientos as $movimiento) {
            $this->reversar($movimiento, 'Reverso de '.$movimiento->descripcion, $actor);
        }
    }

    public function reversar(MovimientoBancario $movimiento, string $motivo, int $actor): void
    {
        DB::transaction(function () use ($movimiento, $motivo, $actor) {
            $grupo = $movimiento->transferencia_id
                ? MovimientoBancario::where('transferencia_id', $movimiento->transferencia_id)->whereNull('reverso_de_id')->get()
                : collect([$movimiento]);
            $cuentas = CuentaBancaria::whereIn('id', $grupo->pluck('cuenta_bancaria_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($grupo as $original) {
                if (MovimientoBancario::where('reverso_de_id', $original->id)->exists() || $original->reverso_de_id) {
                    throw ValidationException::withMessages(['movimiento' => 'Este movimiento ya fue reversado.']);
                }
                $this->asentar($cuentas[$original->cuenta_bancaria_id], [
                    'tipo' => 'REVERSO', 'direccion' => $original->direccion === 'ENTRADA' ? 'SALIDA' : 'ENTRADA',
                    'monto' => $original->monto, 'descripcion' => $motivo, 'reverso_de_id' => $original->id,
                    'clave_idempotencia' => 'REVERSO:'.$original->id, 'creado_por' => $actor,
                ], true);
            }
        });
    }

    private function asentar(CuentaBancaria $cuenta, array $datos, bool $esReverso = false): MovimientoBancario
    {
        if (MovimientoBancario::where('clave_idempotencia', $datos['clave_idempotencia'])->exists()) {
            throw ValidationException::withMessages(['movimiento' => 'Esta operación bancaria ya fue registrada.']);
        }
        if (!$esReverso && !$cuenta->activa) {
            throw ValidationException::withMessages(['cuenta_bancaria_id' => 'La cuenta bancaria está inactiva.']);
        }
        $anterior = (int) round((float) $cuenta->saldo * 100);
        $centavos = (int) round((float) $datos['monto'] * 100);
        $nuevo = $anterior + ($datos['direccion'] === 'ENTRADA' ? $centavos : -$centavos);
        if ($centavos <= 0 || $nuevo < 0 || $nuevo > 9999999999999999) {
            throw ValidationException::withMessages(['monto' => 'El monto debe ser mayor que cero y la cuenta debe tener saldo suficiente.']);
        }
        $movimiento = MovimientoBancario::create([...$datos, 'cuenta_bancaria_id' => $cuenta->id,
            'id_empresa' => $cuenta->id_empresa, 'id_tienda' => $cuenta->id_tienda,
            'monto' => $centavos / 100, 'saldo_anterior' => $anterior / 100, 'saldo_nuevo' => $nuevo / 100]);
        $cuenta->update(['saldo' => $nuevo / 100]);
        return $movimiento;
    }

    private function descripcion(int $tiendaId, string $origen, int $origenId): string
    {
        if ($origen === 'VENTA_PAGO') {
            $venta = DB::table('punto_venta_detalles_pagos as p')->join('punto_venta as v', 'v.id_venta', '=', 'p.id_venta')
                ->where('v.id_tienda', $tiendaId)->where('p.id_venta_detalles_pagos', $origenId)->first(['v.id_venta', 'v.codigo_venta']);
            if (!$venta) {
                throw ValidationException::withMessages(['datos_pagos' => 'No se encontró el pago de la venta para registrar su movimiento bancario.']);
            }
            return 'Cobro de venta '.($venta->codigo_venta ?: '#'.$venta->id_venta).' · Pago #'.$origenId;
        }
        if ($origen === 'FACTURA_PAGO') {
            $factura = DB::table('facturas_detalles_pagos as p')->join('facturas as f', 'f.id_factura', '=', 'p.id_factura')
                ->where('f.id_tienda', $tiendaId)->where('p.id_factura_detalles_pagos', $origenId)->first(['f.id_factura', 'f.codigo_factura']);
            if (!$factura) {
                throw ValidationException::withMessages(['datos_pagos' => 'No se encontró el pago de la factura para registrar su movimiento bancario.']);
            }
            return 'Pago de factura '.($factura->codigo_factura ?: '#'.$factura->id_factura).' · Movimiento #'.$origenId;
        }
        if ($origen === 'PEDIDO_WEB') {
            return 'Cobro del pedido web '.DB::table('pedidos_web')->where('id_tienda', $tiendaId)->where('id', $origenId)->value('codigo');
        }
        return str_replace('_', ' ', $origen).' #'.$origenId;
    }
}
