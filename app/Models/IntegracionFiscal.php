<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntegracionFiscal extends Model
{
    public const ESTADO_PENDIENTE = 'PENDIENTE';
    public const ESTADO_ACTIVA = 'ACTIVA';
    public const ESTADO_ERROR = 'ERROR';
    public const ESTADO_INACTIVA = 'INACTIVA';

    protected $table = 'integraciones_fiscales';

    protected $fillable = [
        'id_tienda', 'proveedor_fiscal_id', 'nombre', 'ambiente', 'url_base',
        'tipo_autenticacion', 'credenciales', 'configuracion', 'estado',
        'predeterminada', 'emision_habilitada', 'ultima_prueba_at',
        'ultima_respuesta', 'creado_por', 'actualizado_por',
    ];

    protected function casts(): array
    {
        return [
            'credenciales' => 'encrypted:array',
            'configuracion' => 'array',
            'predeterminada' => 'boolean',
            'emision_habilitada' => 'boolean',
            'ultima_prueba_at' => 'datetime',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(ProveedorFiscal::class, 'proveedor_fiscal_id');
    }

    public function series(): HasMany
    {
        return $this->hasMany(SerieFiscal::class, 'integracion_fiscal_id');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoFiscal::class, 'integracion_fiscal_id');
    }
}
