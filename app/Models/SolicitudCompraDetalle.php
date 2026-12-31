<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SolicitudCompraDetalle extends Model
{
    protected $table = 'solicitudes_compra_detalles';

    protected $fillable = ['solicitud_compra_id', 'id_articulo', 'cantidad', 'observaciones'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:4'];
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(SolicitudCompra::class, 'solicitud_compra_id');
    }

    public function articulo(): BelongsTo
    {
        return $this->belongsTo(ArticulosModel::class, 'id_articulo', 'id_articulo');
    }

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaSolicitudCompra::class, 'solicitud_compra_detalle_id');
    }
}
