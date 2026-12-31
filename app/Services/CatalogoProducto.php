<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogoProducto
{
    /** Resolver dentro de la misma transacción que guarda el producto. */
    public function resolver(array $datos, int $tiendaId, int $usuarioId): array
    {
        $categoria = $datos['id_categoria'];
        if ($categoria === 'nueva' || (int) $categoria === 0) {
            $nombre = $categoria === 'nueva' ? $datos['categoria_nueva'] : 'General';
            $categoria = $this->buscarOCrear('categorias', 'id_categoria', 'nombre_categoria', $nombre, $tiendaId, $usuarioId);
        }

        $unidad = $datos['id_unidad'];
        if ($unidad === 'nueva' || (int) $unidad === 0) {
            $nombre = $unidad === 'nueva' ? $datos['unidad_nueva'] : 'Unidad';
            $abreviatura = $datos['unidad_abreviatura'] ?? ($unidad === 'nueva' ? $nombre : 'ud');
            $unidad = $this->buscarOCrear('unidades', 'id_unidad', 'nombre_unidad', $nombre, $tiendaId, $usuarioId, [
                'abreviatura_unidad' => $abreviatura,
            ]);
        }

        return ['id_categoria' => (int) $categoria, 'id_unidad' => (int) $unidad];
    }

    private function buscarOCrear(string $tabla, string $clave, string $campo, string $nombre, int $tiendaId, int $usuarioId, array $extras = []): int
    {
        $nombre = trim($nombre);
        $catalogo = DB::table($tabla)->where('id_tienda', $tiendaId);
        $existente = $catalogo->lockForUpdate()->get([$clave, $campo])->first(
            fn ($registro) => Str::lower(trim($registro->{$campo})) === Str::lower($nombre)
        );
        if ($existente) {
            return (int) $existente->{$clave};
        }

        $id = (int) DB::table($tabla)->lockForUpdate()->max($clave) + 1;
        DB::table($tabla)->insert([
            ...$extras, $clave => $id, $campo => $nombre, 'id_tienda' => $tiendaId,
            'creado_por' => $usuarioId, 'fecha_creacion' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }
}
