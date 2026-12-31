<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class EmpresasModel extends Model
{
    
      use HasFactory;

    protected $table = 'empresas';
    protected $primaryKey = 'id_empresa';
    public $incrementing = false;
    protected $keyType = 'int';

    protected $fillable = 
    [
        'id_empresa',    
        'nombre',
        'razon_social',
        'direccion',
        'direccion_2',
        'codigo_postal',
        'poblacion',
        'provincia',
        'correo',
        'nif',
        'pagina_web',
        'telefono',
        'creado_por' ,
        'fecha_creacion',
        'imagen'
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME

    public function scopeAdministradasPor(Builder $query, User $usuario): Builder
    {
        if ($usuario->esSuperadministrador()) {
            return $query;
        }

        return $query->where(fn (Builder $empresas) => $empresas
            ->where('id_empresa', $usuario->id_empresa)
            ->orWhere('creado_por', (string) $usuario->getKey()));
    }
}
