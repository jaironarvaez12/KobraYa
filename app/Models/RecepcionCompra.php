<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecepcionCompra extends Model
{
    protected $table = 'recepciones_compra';

    protected $primaryKey = 'id_recepcion_compra';

    protected $fillable = [
        'id_orden_compra',
        'id_empresa',
        'id_tienda',
        'id_almacen',
        'id_proveedor',
        'codigo',
        'estado',
        'fecha_recepcion',
        'observaciones',
        'creado_por',
        'confirmado_por',
    ];

    protected function casts(): array
    {
        return ['fecha_recepcion' => 'datetime'];
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenCompra::class, 'id_orden_compra', 'id_orden_compra');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(RecepcionCompraDetalle::class, 'id_recepcion_compra', 'id_recepcion_compra');
    }
}
