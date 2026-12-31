<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestauranteMesa extends Model
{
    protected $table = 'restaurante_mesas';
    protected $fillable = ['id_tienda', 'nombre', 'zona', 'capacidad', 'activa', 'cuenta_abierta_id'];
    protected function casts(): array
    {
        return ['activa' => 'boolean', 'capacidad' => 'integer'];
    }
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(VentaEnEspera::class, 'cuenta_abierta_id');
    }
}
