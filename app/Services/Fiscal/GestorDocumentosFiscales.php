<?php

namespace App\Services\Fiscal;

use App\Models\DocumentoFiscal;
use App\Models\EventoFiscal;
use App\Models\FacturasModel;
use App\Models\IntegracionFiscal;
use App\Models\Moneda;
use App\Models\TiendasModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use RuntimeException;
use Throwable;

class GestorDocumentosFiscales
{
    public function __construct(private readonly AdministradorConectoresFiscales $conectores) {}

    public function preparar(FacturasModel $factura, IntegracionFiscal $integracion): DocumentoFiscal
    {
        $tiendaId = (int) session('tienda_actual');
        abort_unless((int) $factura->id_tienda === $tiendaId && (int) $integracion->id_tienda === $tiendaId, 404);
        abort_unless($factura->tipo === 'VENT', 422, 'Solo las facturas de venta pueden emitirse a un cliente.');

        $existente = DocumentoFiscal::where('id_tienda', $tiendaId)
            ->where('id_factura', $factura->id_factura)
            ->where('tipo_documento', 'FACTURA')
            ->first();
        if ($existente) {
            return $existente;
        }

        $snapshot = $this->crearSnapshot($factura);
        $serie = $integracion->series()->where('tipo_documento', 'FACTURA')->where('activa', true)->first();
        if ($serie) {
            data_set($snapshot, 'documento.serie', $serie->serie);
        }
        $documento = DocumentoFiscal::create([
            'id_tienda' => $tiendaId,
            'id_factura' => $factura->id_factura,
            'integracion_fiscal_id' => $integracion->id,
            'serie_fiscal_id' => $serie?->id,
            'tipo_documento' => 'FACTURA',
            'estado' => DocumentoFiscal::BORRADOR,
            'clave_idempotencia' => (string) Str::uuid(),
            'numero_local' => $factura->codigo_factura,
            'moneda' => $snapshot['moneda']['codigo'],
            'tasa_cambio' => $snapshot['moneda']['tasa'],
            'subtotal' => $snapshot['totales']['subtotal'],
            'impuesto' => $snapshot['totales']['impuesto'],
            'total' => $snapshot['totales']['total'],
            'snapshot' => $snapshot,
            'creado_por' => Auth::id(),
        ]);
        $this->evento($documento, 'PREPARADO', null, DocumentoFiscal::BORRADOR, 'Snapshot fiscal creado desde la factura interna.');

        return $documento;
    }

    public function emitir(DocumentoFiscal $documento): DocumentoFiscal
    {
        $tiendaId = (int) session('tienda_actual');
        abort_unless((int) $documento->id_tienda === $tiendaId, 404);

        return DB::transaction(function () use ($documento) {
            $documento = DocumentoFiscal::whereKey($documento->id)->lockForUpdate()->firstOrFail();
            if ($documento->estado === DocumentoFiscal::EMITIDA) {
                return $documento;
            }

            $integracion = IntegracionFiscal::with('proveedor')->findOrFail($documento->integracion_fiscal_id);
            if (! $integracion->emision_habilitada || $integracion->estado !== IntegracionFiscal::ESTADO_ACTIVA) {
                throw new RuntimeException('La conexión debe estar probada y la emisión debe estar habilitada.');
            }

            $anterior = $documento->estado;
            $documento->update([
                'estado' => DocumentoFiscal::PENDIENTE_ENVIO,
                'solicitud' => $documento->snapshot,
                'ultimo_error' => null,
            ]);
            $this->evento($documento, 'ENVIO_INICIADO', $anterior, DocumentoFiscal::PENDIENTE_ENVIO, 'Solicitud enviada al proveedor.');

            try {
                $resultado = $this->conectores->resolver($integracion)
                    ->emitir($integracion, $documento->snapshot ?? [], $documento->clave_idempotencia);
                $config = array_merge(config('facturacion_fiscal.defaults', []), $integracion->configuracion ?? []);
                $datos = $resultado['datos'] ?? [];
                $nuevoEstado = $resultado['estado'];
                $documento->update([
                    'estado' => $nuevoEstado,
                    'respuesta' => $datos,
                    'numero_fiscal' => data_get($datos, $config['response_number_path']),
                    'numero_control' => data_get($datos, $config['response_control_path']),
                    'hash_fiscal' => data_get($datos, $config['response_hash_path']),
                    'emitido_at' => $nuevoEstado === DocumentoFiscal::EMITIDA ? now() : null,
                    'ultimo_error' => $resultado['ok'] ? null : $resultado['mensaje'],
                ]);
                $this->evento($documento, $resultado['ok'] ? 'RESPUESTA_RECIBIDA' : 'RECHAZADO', DocumentoFiscal::PENDIENTE_ENVIO, $nuevoEstado, $resultado['mensaje'], ['http_status' => $datos['http_status'] ?? null]);
            } catch (Throwable $e) {
                $documento->update(['estado' => DocumentoFiscal::CONTINGENCIA, 'ultimo_error' => mb_substr($e->getMessage(), 0, 1000)]);
                $this->evento($documento, 'ERROR_TRANSPORTE', DocumentoFiscal::PENDIENTE_ENVIO, DocumentoFiscal::CONTINGENCIA, 'No fue posible comunicarse con el proveedor.');
            }

            return $documento->fresh(['integracion.proveedor', 'eventos']);
        });
    }

    private function crearSnapshot(FacturasModel $factura): array
    {
        $tienda = TiendasModel::with('empresa')->findOrFail($factura->id_tienda);
        $cliente = DB::table('clientes')->where('id_tienda', $factura->id_tienda)->where('id_cliente', $factura->id_cliente)->first();
        $items = DB::table('facturas_detalles as fd')
            ->join('articulos as a', 'a.id_articulo', '=', 'fd.id_articulo')
            ->where('fd.id_factura', $factura->id_factura)
            ->select('a.id_articulo', 'a.codigo_barra', 'a.referencia', 'a.nombre_articulo', 'a.tipo_iva', 'fd.cantidad', 'fd.precio', 'fd.total')
            ->get()->map(fn ($item) => (array) $item)->all();
        $moneda = Moneda::where('id_tienda', $factura->id_tienda)->where('activo', 'SI')->orderByDesc('es_principal')->first();
        $subtotal = round((float) collect($items)->sum('total'), 2);

        return [
            'version' => '1.0',
            'documento' => [
                'tipo' => 'FACTURA',
                'numero_interno' => $factura->codigo_factura,
                'fecha_emision' => Carbon::parse($factura->fecha_creacion)->toIso8601String(),
            ],
            'emisor' => [
                'razon_social' => $tienda->empresa?->razon_social ?? $tienda->nombre,
                'rif' => $tienda->empresa?->nif,
                'nombre_comercial' => $tienda->nombre,
                'direccion_fiscal' => $tienda->empresa?->direccion ?? $tienda->direccion,
                'telefono' => $tienda->telefono,
                'correo' => $tienda->correo,
            ],
            'receptor' => [
                'nombre' => $cliente?->nombre_cliente ?? 'CONSUMIDOR FINAL',
                'documento' => $cliente?->dni,
                'direccion' => $cliente?->direccion,
                'telefono' => $cliente?->telefono,
                'correo' => $cliente?->correo,
            ],
            'moneda' => [
                'codigo' => strtoupper($factura->moneda_operacion ?: ($moneda?->abreviatura_moneda ?? 'VES')),
                'tasa' => $factura->bcv_bs_por_usd !== null ? (float) $factura->bcv_bs_por_usd : (float) ($moneda?->tasa_cambio ?? 1),
                'fecha_tasa' => $factura->bcv_fecha_valor ?: null,
            ],
            'items' => $items,
            'totales' => [
                'subtotal' => $subtotal,
                'descuento' => round((float) $factura->descuento, 2),
                'igtf' => round((float) $factura->igtf_monto, 2), 'igtf_base' => round((float) $factura->igtf_base, 2),
                'impuesto' => round((float) $factura->impuesto, 2),
                'envio' => round((float) $factura->envio, 2),
                'total' => round((float) $factura->total, 2),
            ],
        ];
    }

    private function evento(DocumentoFiscal $documento, string $tipo, ?string $anterior, ?string $nuevo, string $mensaje, array $metadatos = []): void
    {
        EventoFiscal::create([
            'documento_fiscal_id' => $documento->id,
            'id_tienda' => $documento->id_tienda,
            'tipo' => $tipo,
            'estado_anterior' => $anterior,
            'estado_nuevo' => $nuevo,
            'mensaje' => $mensaje,
            'metadatos' => $metadatos,
            'creado_por' => Auth::id(),
            'created_at' => now(),
        ]);
    }
}
