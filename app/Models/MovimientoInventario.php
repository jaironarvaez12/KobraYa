<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';

    protected $primaryKey = 'id_movimiento_inventario';

    protected $fillable = [
        'id_empresa',
        'id_tienda',
        'id_almacen',
        'id_articulo',
        'tipo',
        'direccion',
        'cantidad',
        'stock_anterior',
        'stock_nuevo',
        'origen_tipo',
        'origen_id',
        'origen_detalle_id',
        'descripcion',
        'creado_por',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'stock_anterior' => 'decimal:4',
            'stock_nuevo' => 'decimal:4',
        ];
    }

    public function articulo(): BelongsTo
    {
        return $this->belongsTo(ArticulosModel::class, 'id_articulo', 'id_articulo');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(AlmacenesModel::class, 'id_almacen', 'id_almacen');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
