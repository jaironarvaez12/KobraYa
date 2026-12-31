<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
class TiendasModel extends Model
{
     use HasFactory;

    protected $table = 'tiendas';
    protected $primaryKey = 'id_tienda';
    public $incrementing = false;
    protected $keyType = 'int';

    protected $fillable = 
    [
        'id_tienda',    
        'id_empresa',    
        'nombre',
        'slug',
        'direccion',
        'direccion_2',
        'codigo_postal',
        'poblacion',
        'provincia',
        'correo',
        'telefono',
        'telefono_2',
        'creado_por' ,
        'fecha_creacion',
        'imagen',
        'imagen_oscura',
        'favicon',
        'color_acento',
        'estado_plataforma',
        'moneda_catalogo',
    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(EmpresasModel::class, 'id_empresa', 'id_empresa');
    }

    public function scopeAsignadasA(Builder $query, User $usuario): Builder
    {
        if ($usuario->esSuperadministrador()) {
            return $query;
        }

        return $query->whereHas('usuarios', fn (Builder $usuarios) => $usuarios
            ->whereKey($usuario->getKey())->where('usuarios_tiendas.activo', 'SI'));
    }

    public function almacenes(): HasMany
    {
        return $this->hasMany(AlmacenesModel::class, 'id_tienda', 'id_tienda')->orderBy('nombre_almacen');
    }

    public function suscripcion(): HasOne
    {
        return $this->hasOne(Suscripcion::class, 'id_tienda', 'id_tienda');
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'usuarios_tiendas', 'id_tienda', 'id_usuario', 'id_tienda', 'id')
            ->withPivot('activo');
    }

    public function configuracionWeb(): HasOne
    {
        return $this->hasOne(TiendaWebConfiguracion::class, 'id_tienda', 'id_tienda');
    }

    public function dominios(): HasMany
    {
        return $this->hasMany(DominioTienda::class, 'id_tienda', 'id_tienda');
    }

    public function pedidosWeb(): HasMany
    {
        return $this->hasMany(PedidoWeb::class, 'id_tienda', 'id_tienda');
    }

    public function zonasEntrega(): HasMany
    {
        return $this->hasMany(ZonaEntrega::class, 'id_tienda', 'id_tienda');
    }

}
