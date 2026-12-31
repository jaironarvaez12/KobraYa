<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DominioTienda extends Model
{
    protected $table = 'dominios_tienda';

    protected $fillable = [
        'id_tienda', 'dominio', 'tipo', 'estado', 'es_principal',
        'codigo_verificacion', 'verificado_en',
    ];

    protected function casts(): array
    {
        return ['es_principal' => 'boolean', 'verificado_en' => 'datetime'];
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(TiendasModel::class, 'id_tienda', 'id_tienda');
    }
}
