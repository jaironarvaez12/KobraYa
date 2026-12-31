<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SolicitudCompra extends Model
{
    protected $table = 'solicitudes_compra';

    protected $fillable = ['id_empresa', 'id_tienda', 'id_almacen', 'codigo', 'estado', 'motivo', 'fecha_requerida', 'observaciones', 'creado_por'];

    protected function casts(): array
    {
        return ['fecha_requerida' => 'date'];
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(SolicitudCompraDetalle::class);
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(AlmacenesModel::class, 'id_almacen', 'id_almacen');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
