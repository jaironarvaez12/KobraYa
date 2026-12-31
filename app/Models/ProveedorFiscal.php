<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProveedorFiscal extends Model
{
    protected $table = 'proveedores_fiscales';

    protected $fillable = [
        'codigo', 'nombre', 'driver', 'descripcion', 'documentacion_url', 'capacidades', 'activo',
    ];

    protected function casts(): array
    {
        return ['capacidades' => 'array', 'activo' => 'boolean'];
    }

    public function integraciones(): HasMany
    {
        return $this->hasMany(IntegracionFiscal::class, 'proveedor_fiscal_id');
    }
}
