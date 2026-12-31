<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenCompraDetalle extends Model
{
    protected $table = 'ordenes_compra_detalles';

    protected $primaryKey = 'id_orden_compra_detalle';

    protected $fillable = [
        'id_orden_compra',
        'id_articulo',
        'descripcion',
        'cantidad',
        'cantidad_recibida',
        'precio_unitario',
        'porcentaje_impuesto',
        'subtotal',
        'impuesto',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'cantidad_recibida' => 'decimal:4',
            'precio_unitario' => 'decimal:4',
            'porcentaje_impuesto' => 'decimal:4',
            'subtotal' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenCompra::class, 'id_orden_compra', 'id_orden_compra');
    }

    public function articulo(): BelongsTo
    {
        return $this->belongsTo(ArticulosModel::class, 'id_articulo', 'id_articulo');
    }
}
