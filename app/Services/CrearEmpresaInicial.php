<?php

namespace App\Services;

use App\Models\ConfiguracionOperativa;
use App\Models\EmpresasModel;
use App\Models\TiendasModel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class CrearEmpresaInicial
{
    public function __construct(
        private readonly GestionSuscripciones $suscripciones,
        private readonly CrearSucursal $sucursales,
    ) {
    }

    public function ejecutar(User $usuario, array $datos, bool $iniciarPrueba = true): TiendasModel
    {
        return DB::transaction(function () use ($usuario, $datos, $iniciarPrueba) {
            $ubicacion = [
                'direccion' => trim($datos['direccion']),
                'direccion_2' => $datos['direccion_2'] ?? null,
                'codigo_postal' => trim($datos['codigo_postal'] ?? '0000'),
                'poblacion' => trim($datos['ciudad']),
                'provincia' => trim($datos['estado']),
                'correo' => $datos['correo'] ?? $usuario->email,
                'telefono' => trim($datos['telefono']),
            ];

            $empresa = EmpresasModel::create([
                ...$ubicacion,
                'id_empresa' => (int) EmpresasModel::query()->lockForUpdate()->max('id_empresa') + 1,
                'nombre' => trim($datos['nombre_empresa']),
                'razon_social' => trim($datos['razon_social']),
                'nif' => strtoupper(trim($datos['rif'])),
                'pagina_web' => $datos['pagina_web'] ?? null,
                'imagen' => $datos['imagen'] ?? null,
                'fecha_creacion' => now(),
                'creado_por' => $usuario->id,
            ]);

            ConfiguracionOperativa::create([
                'id_empresa' => $empresa->getKey(),
                'modo_compras' => $datos['modo_compras'] ?? 'DIRECTA',
                'modo_ventas' => ($datos['tipo_negocio'] ?? 'COMERCIO') === 'RESTAURANTE' ? 'RESTAURANTE' : 'POS',
            ]);

            $tienda = $this->sucursales->ejecutar(
                $empresa,
                $usuario,
                trim($datos['nombre_tienda'] ?? 'Sede principal'),
                $ubicacion,
                activarWeb: $iniciarPrueba,
            );

            if ($iniciarPrueba || $usuario->id_empresa === null) {
                $usuario->forceFill(['id_empresa' => $empresa->getKey()])->save();
            }

            if (! $usuario->hasRole('administrador')) {
                Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
                $usuario->assignRole('administrador');
            }

            if ($iniciarPrueba) {
                $this->suscripciones->crearPrueba(
                    $tienda,
                    max(1, (int) ($datos['dias_prueba'] ?? config('saas.default_trial_days', 15))),
                    $datos['actor_suscripcion'] ?? null,
                );
            }

            return $tienda;
        }, 3);
    }
}
