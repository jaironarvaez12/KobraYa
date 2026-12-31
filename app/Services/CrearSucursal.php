<?php

namespace App\Services;

use App\Models\AlmacenesModel;
use App\Models\CajasModel;
use App\Models\EmpresasModel;
use App\Models\TiendasModel;
use App\Models\TiendaWebConfiguracion;
use App\Models\User;
use App\Models\Usuarios_TiendasModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CrearSucursal
{
    public function __construct(
        private readonly ImpuestosIniciales $impuestos,
        private readonly MonedasBase $monedas,
    ) {
    }

    public function ejecutar(EmpresasModel $empresa, User $usuario, string $nombre, array $ubicacion, bool $activarWeb = false): TiendasModel
    {
        return DB::transaction(function () use ($empresa, $usuario, $nombre, $ubicacion, $activarWeb) {
            $fecha = now();
            $tiendaId = (int) TiendasModel::query()->lockForUpdate()->max('id_tienda') + 1;
            $baseSlug = Str::substr(Str::slug($nombre), 0, 200) ?: 'tienda-'.$tiendaId;
            $slug = $baseSlug;
            for ($sufijo = 2; TiendasModel::where('slug', $slug)->exists(); $sufijo++) {
                $slug = $baseSlug.'-'.$sufijo;
            }

            $auditoria = ['fecha_creacion' => $fecha, 'creado_por' => $usuario->id];
            $tienda = TiendasModel::create([
                ...$ubicacion, ...$auditoria,
                'id_tienda' => $tiendaId,
                'id_empresa' => $empresa->getKey(),
                'nombre' => $nombre,
                'slug' => $slug,
                'moneda_catalogo' => 'VES',
            ]);

            $almacen = AlmacenesModel::create([
                ...$ubicacion, ...$auditoria,
                'id_almacen' => (int) AlmacenesModel::query()->lockForUpdate()->max('id_almacen') + 1,
                'id_tienda' => $tiendaId,
                'nombre_almacen' => 'Almacén principal',
            ]);

            CajasModel::create([
                ...$auditoria,
                'id_caja' => (int) CajasModel::query()->lockForUpdate()->max('id_caja') + 1,
                'id_tienda' => $tiendaId,
                'nombre_caja' => 'Caja principal',
            ]);

            $this->monedas->crearPara($tiendaId, (string) $usuario->id);

            Usuarios_TiendasModel::create([
                'id_usuario_tienda' => (int) Usuarios_TiendasModel::query()->lockForUpdate()->max('id_usuario_tienda') + 1,
                'id_tienda' => $tiendaId,
                'id_usuario' => $usuario->id,
                'activo' => 'SI',
            ]);

            TiendaWebConfiguracion::create([
                'id_tienda' => $tiendaId,
                'id_almacen' => $almacen->getKey(),
                'activa' => $activarWeb,
                'tema' => 'MODERNO',
                'titulo' => 'Compra fácil, recibe a tu manera',
                'descripcion' => 'Explora nuestro catálogo y arma tu pedido en pocos pasos.',
                'whatsapp' => $ubicacion['telefono'],
                'moneda' => 'VES',
                'metodos_entrega' => 'RETIRO,DELIVERY',
                'reserva_minutos' => 120,
            ]);

            $this->impuestos->crearPara($tiendaId, (string) $usuario->id);

            return $tienda->refresh();
        }, 3);
    }
}
