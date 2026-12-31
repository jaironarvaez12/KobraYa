<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerfilEmpresa extends Model
{
    protected $table = 'perfiles_empresa';

    protected $fillable = ['id_empresa', 'role_id', 'permisos', 'actualizado_por'];

    protected function casts(): array
    {
        return ['permisos' => 'array'];
    }
}
