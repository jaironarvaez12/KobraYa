<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecepcionCompraDetalle extends Model
{
    protected $table = 'recepciones_compra_detalles';

    protected $primaryKey = 'id_recepcion_compra_detalle';

    protected $fillable = [
        'id_recepcion_compra',
        'id_orden_compra_detalle',
        'id_articulo',
        'cantidad',
        'observaciones',
    ];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:4'];
    }

    public function articulo(): BelongsTo
    {
        return $this->belongsTo(ArticulosModel::class, 'id_articulo', 'id_articulo');
    }

    public function detalleOrden(): BelongsTo
    {
        return $this->belongsTo(OrdenCompraDetalle::class, 'id_orden_compra_detalle', 'id_orden_compra_detalle');
    }
}
