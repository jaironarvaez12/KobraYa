<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DespachoVentaDetalle extends Model
{
    protected $table = 'despachos_venta_detalles';

    protected $fillable = ['despacho_venta_id', 'id_articulo', 'cantidad'];

    public function articulo(): BelongsTo
    {
        return $this->belongsTo(ArticulosModel::class, 'id_articulo', 'id_articulo');
    }
}
