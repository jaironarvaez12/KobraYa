<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservaInventario extends Model
{
    protected $table = 'reservas_inventario';
    protected $fillable = ['pedido_web_id', 'id_tienda', 'id_almacen', 'id_articulo', 'cantidad', 'estado', 'vence_en', 'aplicada_en'];
    protected function casts(): array { return ['cantidad' => 'decimal:4', 'vence_en' => 'datetime', 'aplicada_en' => 'datetime']; }
    public function pedido(): BelongsTo { return $this->belongsTo(PedidoWeb::class, 'pedido_web_id'); }
}
