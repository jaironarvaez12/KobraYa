<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\TiendasModel;
class Usuarios_TiendasModel extends Model
{
    use HasFactory;
    protected $table = 'usuarios_tiendas';
    protected $primaryKey = 'id_usuario_tienda';
    public $incrementing = false;
    protected $keyType = 'int';

    protected $fillable = [
        'id_usuario_tienda',
        'id_tienda',
    	'id_usuario',
        'activo',
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcioon para formateo de la fecha
    public function tienda()
        {
            return $this->belongsTo(TiendasModel::class, 'id_tienda', 'id_tienda')
                ->select(['id_tienda', 'nombre']);
        }


    public static function Tiendas($IdUsuario)
    {
        return DB::table('usuarios_tiendas as ut')
            ->join('tiendas as t', 't.id_tienda', '=', 'ut.id_tienda')
                ->select(
                   
                    'ut.id_tienda',
                    'ut.id_usuario_tienda',
                    't.nombre',
                    )
                ->where('ut.id_usuario', '=', $IdUsuario)
                ->where('ut.activo', '=', 'SI')
                ->get();
    }
    public static function Usuarios($IdTienda)
    {
        return DB::table('usuarios_tiendas as ut')
            ->join('users as u', 'u.id', '=', 'ut.id_usuario')
            ->join('tiendas as t', 't.id_tienda', '=', 'ut.id_tienda')
                ->select(
                    'u.id',
                    'u.name',
                    'u.email',
                    'ut.id_tienda',
    
                    )
                ->where('ut.id_tienda', '=', $IdTienda)
                ->where('ut.activo', '=', 'SI')
                ->where('u.activo', '=', 'SI')
                ->where('u.es_superadministrador', false)
                ->whereColumn('u.id_empresa', 't.id_empresa')
                ->get();
    }



    public static function BuscarUsuario($usuario, $idTienda)
{
    $usuario = trim((string) $usuario);

    return DB::table('usuarios_tiendas as ut')
        ->join('users as u', 'u.id', '=', 'ut.id_usuario')
        ->join('tiendas as t', 't.id_tienda', '=', 'ut.id_tienda')
        ->where('u.activo', 'SI')
        ->where('u.es_superadministrador', false)
        ->whereColumn('u.id_empresa', 't.id_empresa')
        ->where('ut.id_tienda', $idTienda)
        ->where('ut.activo', 'SI')
        ->when($usuario !== '', function ($q) use ($usuario) {
            $q->where(function ($q2) use ($usuario) {
                // parecido por nombre
                $q2->where('u.name', 'like', "%{$usuario}%");

                // si el término es numérico, permite buscar por ID exacto
                if (is_numeric($usuario)) {
                    $q2->orWhere('u.id', (int) $usuario);
                }
            });
        })
        ->orderBy('u.name', 'asc')
        ->select(['u.id', 'u.name'])
        ->get();
}
}
