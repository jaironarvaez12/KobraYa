<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImpuestosIniciales
{
    // Referencias de catálogo: Ley del IVA, G.O. 6.507 Extraordinario, arts. 17, 18, 63 y 64.
    private const OPCIONES = [
        ['IVA general', 16, ['iva general', 'iva']],
        ['IVA reducido', 8, ['iva reducido', 'iva']],
        ['Exento de IVA', 0, ['exento de iva', 'exento', 'iva exento']],
    ];

    public function crearPara(int $tiendaId, string $creadoPor): void
    {
        DB::transaction(function () use ($tiendaId, $creadoPor) {
            $id = (int) DB::table('impuestos')->lockForUpdate()->max('id_impuesto');
            $impuestos = DB::table('impuestos')->where('id_tienda', $tiendaId)->get();
            foreach (self::OPCIONES as [$nombre, $porcentaje, $alias]) {
                $existe = $impuestos->contains(function ($impuesto) use ($porcentaje, $alias) {
                    $nombre = Str::lower(Str::ascii($impuesto->nombre_impuesto));
                    $nombre = trim(preg_replace('/\s*\(?\s*\d+(?:[.,]\d+)?\s*%?\s*\)?$/', '', $nombre));
                    return (float) $impuesto->porcentaje === (float) $porcentaje && in_array($nombre, $alias, true);
                });
                if (! $existe) {
                    DB::table('impuestos')->insert([
                        'id_impuesto' => ++$id, 'id_tienda' => $tiendaId, 'nombre_impuesto' => $nombre,
                        'porcentaje' => $porcentaje, 'creado_por' => $creadoPor,
                        'fecha_creacion' => now(), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }, 3);
    }
}
