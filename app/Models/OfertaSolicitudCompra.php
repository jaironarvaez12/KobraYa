<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfertaSolicitudCompra extends Model
{
    protected $table = 'ofertas_solicitud_compra';

    protected $fillable = ['solicitud_compra_detalle_id', 'id_proveedor', 'moneda', 'precio_unitario', 'porcentaje_impuesto', 'dias_entrega', 'referencia', 'creado_por'];

    protected function casts(): array
    {
        return ['precio_unitario' => 'decimal:4', 'porcentaje_impuesto' => 'decimal:4'];
    }

    public function detalle(): BelongsTo
    {
        return $this->belongsTo(SolicitudCompraDetalle::class, 'solicitud_compra_detalle_id');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(ProveedoresModel::class, 'id_proveedor', 'id_proveedor');
    }
}
