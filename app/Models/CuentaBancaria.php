<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CuentaBancaria extends Model
{
    protected $table = 'cuentas_bancarias';
    protected $fillable = ['id_empresa', 'id_tienda', 'nombre', 'banco', 'numero', 'titular', 'moneda', 'saldo', 'activa', 'creado_por', 'clave_alta'];

    protected function casts(): array
    {
        return ['saldo' => 'decimal:2', 'activa' => 'boolean'];
    }
}
