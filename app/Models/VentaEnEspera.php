<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VentaEnEspera extends Model
{
    protected $table = 'ventas_en_espera';

    protected $fillable = ['id_empresa', 'id_tienda', 'id_cliente', 'cliente_ocasional', 'id_almacen', 'nombre', 'articulos', 'totales', 'estado', 'creado_por', 'mesa_id', 'version', 'comensales', 'nota_mesa', 'moneda_mesa', 'venta_mesa_id', 'cerrada_at'];

    protected function casts(): array
    {
        return ['articulos' => 'array', 'totales' => 'array', 'version' => 'integer', 'cerrada_at' => 'datetime'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(ClientesModel::class, 'id_cliente', 'id_cliente');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(RestauranteMesa::class, 'mesa_id');
    }
}
