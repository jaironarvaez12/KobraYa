<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoWebDetalle extends Model
{
    protected $table = 'pedidos_web_detalles';
    protected $fillable = ['pedido_web_id', 'id_articulo', 'nombre', 'variante_color', 'variante_talla', 'precio_unitario', 'cantidad', 'subtotal'];
    protected function casts(): array { return ['precio_unitario' => 'decimal:2', 'cantidad' => 'decimal:4', 'subtotal' => 'decimal:2']; }
    public function pedido(): BelongsTo { return $this->belongsTo(PedidoWeb::class, 'pedido_web_id'); }
    public function articulo(): BelongsTo { return $this->belongsTo(ArticulosModel::class, 'id_articulo', 'id_articulo'); }
}
