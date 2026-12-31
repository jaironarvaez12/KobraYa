<?php

namespace App\Services\Cashea;

use App\Models\{CuentaBancaria, IntegracionCashea, OperacionCashea, TiendasModel};
use App\Services\TasaBcv;
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PreparacionCashea
{
    public function guardar(int $tiendaId, array $datos, int $actor): IntegracionCashea
    {
        return DB::transaction(function () use ($tiendaId, $datos, $actor) {
            $tienda = TiendasModel::lockForUpdate()->findOrFail($tiendaId);
            if (!empty($datos['cuenta_liquidacion_id'])) {
                $valida = CuentaBancaria::where('id_tienda', $tiendaId)->where('id_empresa', $tienda->id_empresa)
                    ->where('activa', true)->whereKey($datos['cuenta_liquidacion_id'])->lockForUpdate()->first();
                if (!$valida) throw ValidationException::withMessages(['cuenta_liquidacion_id' => 'Selecciona una cuenta activa de esta sucursal.']);
            }
            $integracion = IntegracionCashea::firstOrNew(['id_tienda' => $tiendaId, 'ambiente' => $datos['ambiente']]);
            if (!$integracion->exists) $integracion->creado_por = $actor;
            $integracion->fill(collect($datos)->only(['afiliacion_confirmada', 'comercio_id', 'sucursal_id', 'punto_venta_id', 'cuenta_liquidacion_id'])->all());
            $integracion->id_empresa = $tienda->id_empresa;
            $integracion->actualizado_por = $actor;
            if (!empty($datos['eliminar_credencial'])) $integracion->api_key = null;
            elseif (filled($datos['api_key'] ?? null)) $integracion->api_key = $datos['api_key'];
            $integracion->save();
            return $integracion;
        });
    }

    public function simular(int $tiendaId, array $datos, int $actor): OperacionCashea
    {
        $datos = Validator::make($datos, [
            'clave_idempotencia' => ['required', 'uuid'],
            'monto_total' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:1000000'],
            'monto_inicial' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'lte:monto_total'],
        ])->validate();
        $total = (int) round((float) $datos['monto_total'] * 100);
        $inicial = (int) round((float) $datos['monto_inicial'] * 100);
        $snapshot = ['origen' => 'SIMULADOR', 'moneda' => 'USD', 'total_centavos' => $total, 'inicial_centavos' => $inicial];
        $huella = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($tiendaId, $datos, $actor, $total, $inicial, $snapshot, $huella) {
            $tienda = TiendasModel::lockForUpdate()->findOrFail($tiendaId);
            $anterior = OperacionCashea::where('id_tienda', $tiendaId)->where('ambiente', 'PRUEBAS')
                ->where('clave_idempotencia', $datos['clave_idempotencia'])->first();
            if ($anterior) {
                if ($anterior->huella !== $huella) throw ValidationException::withMessages(['monto_total' => 'Esta referencia ya corresponde a otra simulación. Recarga el formulario.']);
                return $anterior;
            }
            $integracion = IntegracionCashea::firstOrCreate(['id_tienda' => $tiendaId, 'ambiente' => 'PRUEBAS'],
                ['id_empresa' => $tienda->id_empresa, 'creado_por' => $actor, 'actualizado_por' => $actor]);
            $bcv = app(TasaBcv::class)->vigente();
            return OperacionCashea::create([
                'uuid' => (string) Str::uuid(), 'integracion_cashea_id' => $integracion->id,
                'id_tienda' => $tiendaId, 'id_empresa' => $tienda->id_empresa, 'ambiente' => 'PRUEBAS', 'simulada' => true,
                'clave_idempotencia' => $datos['clave_idempotencia'], 'huella' => $huella, 'estado' => 'PENDIENTE', 'version' => 1,
                'moneda' => 'USD', 'monto_total' => $total / 100, 'monto_inicial' => $inicial / 100,
                'monto_financiado' => ($total - $inicial) / 100, 'tasa_bcv' => $bcv->bs_por_usd ?? null,
                'fecha_tasa_bcv' => $bcv->fecha_valor ?? null, 'origen_tipo' => 'SIMULADOR', 'snapshot' => $snapshot,
                'creado_por' => $actor, 'actualizado_por' => $actor,
            ]);
        });
    }

    public function resolverSimulacion(int $id, int $tiendaId, string $estado, int $version, int $actor): void
    {
        DB::transaction(function () use ($id, $tiendaId, $estado, $version, $actor) {
            $operacion = OperacionCashea::where('id_tienda', $tiendaId)->lockForUpdate()->findOrFail($id);
            if (!$operacion->simulada || $operacion->ambiente !== 'PRUEBAS') throw ValidationException::withMessages(['estado' => 'Solo se pueden resolver simulaciones locales.']);
            if ($operacion->version !== $version || $operacion->estado !== 'PENDIENTE') throw ValidationException::withMessages(['estado' => 'Esta simulación ya cambió. Recarga para ver su estado actual.']);
            if (!in_array($estado, ['APROBADA', 'RECHAZADA', 'CANCELADA'], true)) throw ValidationException::withMessages(['estado' => 'Selecciona un resultado válido.']);
            $operacion->update(['estado' => $estado, 'version' => $version + 1, 'actualizado_por' => $actor, 'resuelta_at' => now()]);
        });
    }
}
