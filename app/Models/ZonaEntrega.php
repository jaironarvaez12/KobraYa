<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ZonaEntrega extends Model
{
    protected $table = 'zonas_entrega';

    protected $fillable = ['id_tienda', 'nombre', 'precio', 'activa', 'orden'];

    protected function casts(): array
    {
        return ['precio' => 'decimal:2', 'activa' => 'boolean', 'orden' => 'integer'];
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(TiendasModel::class, 'id_tienda', 'id_tienda');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(PedidoWeb::class, 'id_zona_entrega');
    }
}
