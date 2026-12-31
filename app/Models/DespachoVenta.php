<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DespachoVenta extends Model
{
    protected $table = 'despachos_venta';

    protected $fillable = ['id_empresa', 'id_tienda', 'id_venta', 'id_almacen', 'codigo', 'estado', 'fecha_despacho', 'creado_por'];

    protected function casts(): array
    {
        return ['fecha_despacho' => 'datetime'];
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DespachoVentaDetalle::class);
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Punto_VentaModel::class, 'id_venta', 'id_venta');
    }
}
