<?php

namespace App\Models;

use App\Models\Concerns\ConTasaBcv;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrdenCompra extends Model
{
    use ConTasaBcv;

    protected $table = 'ordenes_compra';

    protected $primaryKey = 'id_orden_compra';

    protected $fillable = [
        'solicitud_compra_id',
        'id_empresa',
        'id_tienda',
        'id_almacen',
        'id_proveedor',
        'codigo',
        'tipo_compra',
        'estado',
        'moneda',
        'subtotal',
        'descuento',
        'impuesto',
        'envio',
        'total',
        'observaciones',
        'fecha_emision',
        'creado_por',
        'aprobada_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'datetime',
            'subtotal' => 'decimal:2',
            'descuento' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'envio' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(OrdenCompraDetalle::class, 'id_orden_compra', 'id_orden_compra');
    }

    public function recepciones(): HasMany
    {
        return $this->hasMany(RecepcionCompra::class, 'id_orden_compra', 'id_orden_compra');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(ProveedoresModel::class, 'id_proveedor', 'id_proveedor');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(AlmacenesModel::class, 'id_almacen', 'id_almacen');
    }
}
