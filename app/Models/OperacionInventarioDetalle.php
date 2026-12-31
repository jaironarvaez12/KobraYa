<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperacionInventarioDetalle extends Model
{
    protected $table = 'operaciones_inventario_detalles';

    protected $fillable = ['operacion_inventario_id', 'id_articulo', 'cantidad', 'stock_anterior_origen', 'stock_nuevo_origen', 'stock_anterior_destino', 'stock_nuevo_destino'];
}
