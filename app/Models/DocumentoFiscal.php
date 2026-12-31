<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentoFiscal extends Model
{
    use HasUuids;

    public const BORRADOR = 'BORRADOR';
    public const PENDIENTE_ENVIO = 'PENDIENTE_ENVIO';
    public const PENDIENTE_CONFIRMACION = 'PENDIENTE_CONFIRMACION';
    public const EMITIDA = 'EMITIDA';
    public const RECHAZADA = 'RECHAZADA';
    public const CONTINGENCIA = 'CONTINGENCIA';

    protected $table = 'documentos_fiscales';

    protected $fillable = [
        'id', 'id_tienda', 'id_factura', 'integracion_fiscal_id', 'serie_fiscal_id',
        'tipo_documento', 'estado', 'clave_idempotencia', 'numero_local',
        'numero_fiscal', 'numero_control', 'hash_fiscal', 'moneda', 'tasa_cambio',
        'subtotal', 'impuesto', 'total', 'snapshot', 'solicitud', 'respuesta',
        'ultimo_error', 'emitido_at', 'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'encrypted:array',
            'solicitud' => 'encrypted:array',
            'respuesta' => 'encrypted:array',
            'tasa_cambio' => 'decimal:8',
            'subtotal' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'total' => 'decimal:2',
            'emitido_at' => 'datetime',
        ];
    }

    public function integracion(): BelongsTo
    {
        return $this->belongsTo(IntegracionFiscal::class, 'integracion_fiscal_id');
    }

    public function serie(): BelongsTo
    {
        return $this->belongsTo(SerieFiscal::class, 'serie_fiscal_id');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(EventoFiscal::class, 'documento_fiscal_id')->orderByDesc('created_at');
    }
}
