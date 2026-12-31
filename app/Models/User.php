<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Traits\HasRoles;
use App\Services\PermisosModulos;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable,HasRoles; 

    public const MODULOS_OPERATIVOS = [
        'ventas.operar' => 'Ventas',
        'compras.operar' => 'Compras',
        'inventario.operar' => 'Inventario',
        'cajas.operar' => 'Finanzas',
        'reportes.ver' => 'Reportes',
        'marketing.operar' => 'Marketing y seguimiento',
        'consultas.ver' => 'Monedas e impuestos',
    ];
 
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'id_empresa',
        'activo',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'es_superadministrador' => 'boolean',
            'permisos_operativos' => 'array',
        ];
    }

    public function tiendas(): BelongsToMany
    {
        return $this->belongsToMany(
            TiendasModel::class,
            'usuarios_tiendas',
            'id_usuario',
            'id_tienda',
            'id',
            'id_tienda'
        )->withPivot('activo');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(EmpresasModel::class, 'id_empresa', 'id_empresa');
    }

    public function esSuperadministrador(): bool
    {
        return (bool) $this->es_superadministrador;
    }

    public function puedeUsarModulo(string $permiso, string $accion = 'ver'): bool
    {
        $empresaId = (int) session('empresa_actual');

        if ($this->esSuperadministrador() || $this->administraEmpresa($empresaId)) {
            return true;
        }

        if ($this->permisos_operativos !== null && (int) $this->id_empresa === $empresaId) {
            if (array_is_list($this->permisos_operativos)) {
                return in_array($permiso, $this->permisos_operativos, true);
            }

            $clave = array_search($permiso, array_map(fn ($modulo) => $modulo['permiso'], PermisosModulos::MODULOS), true);

            return in_array($accion, $this->permisos_operativos[$clave] ?? [], true);
        }

        if ($this->roles->isEmpty()) {
            return ($permiso === 'consultas.ver' && $accion === 'ver') || $this->can($permiso);
        }

        $claveCache = 'perfiles_empresa.'.$empresaId.'.'.$this->getKey();
        $matrices = request()->attributes->get($claveCache);
        if ($matrices === null) {
            $matrices = $this->roles->map(fn ($rol) => PermisosModulos::porRol($rol, $empresaId))->all();
            if ($this->permissions->isNotEmpty()
                && !PerfilEmpresa::where('id_empresa', $empresaId)->whereIn('role_id', $this->roles->modelKeys())->exists()) {
                $matrices[] = PermisosModulos::ampliarModulos($this->permissions->pluck('name')->all());
            }
            request()->attributes->set($claveCache, $matrices);
        }

        foreach ($matrices as $matriz) {
            foreach (PermisosModulos::MODULOS as $clave => $configuracion) {
                if ($configuracion['permiso'] === $permiso && in_array($accion, $matriz[$clave] ?? [], true)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function puedeAccederRuta(string $ruta, string $metodo = 'GET'): bool
    {
        return PermisosModulos::puedeAccederRuta($this, $ruta, $metodo);
    }

    public function administraEmpresa(?int $empresaId, bool $incluyeGerente = false): bool
    {
        if ($empresaId && $this->esSuperadministrador()) {
            return true;
        }

        if (! $empresaId || ! $this->hasAnyRole($incluyeGerente ? ['administrador', 'gerente'] : ['administrador'])) {
            return false;
        }

        return (int) $this->id_empresa === $empresaId
            || EmpresasModel::administradasPor($this)->whereKey($empresaId)->exists();
    }
}
