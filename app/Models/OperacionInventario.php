<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OperacionInventario extends Model
{
    protected $table = 'operaciones_inventario';

    protected $fillable = ['id_empresa', 'id_tienda', 'codigo', 'tipo', 'id_almacen_origen', 'id_almacen_destino', 'motivo', 'creado_por'];

    public function detalles(): HasMany
    {
        return $this->hasMany(OperacionInventarioDetalle::class);
    }
}
