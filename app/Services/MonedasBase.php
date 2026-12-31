<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class MonedasBase
{
    public function __construct(private readonly TasaBcv $bcv)
    {
    }

    public function crearPara(int $tiendaId, string $usuario): void
    {
        DB::transaction(function () use ($tiendaId, $usuario) {
            $id = (int) DB::table('monedas')->lockForUpdate()->max('id_moneda');
            $catalogo = DB::table('monedas')->where('id_tienda', $tiendaId);
            $hayPrincipal = (clone $catalogo)->where('es_principal', true)->where('activo', 'SI')->exists();
            if (! $hayPrincipal) {
                (clone $catalogo)->where('es_principal', true)->update(['es_principal' => false]);
            }

            foreach (['VES' => ['Bolívar', 'Bs.'], 'USD' => ['Dólar estadounidense', '$']] as $codigo => [$nombre, $simbolo]) {
                $consulta = (clone $catalogo)->where('abreviatura_moneda', $codigo);
                $moneda = $consulta->first();
                $principal = ! $hayPrincipal && $codigo === 'VES';
                if ($moneda) {
                    $consulta->update([
                        'abreviatura_moneda' => $codigo, 'activo' => 'SI',
                        ...($principal ? ['es_principal' => true, 'tasa_cambio' => 1] : []),
                    ]);
                    continue;
                }

                DB::table('monedas')->insert([
                    'id_moneda' => ++$id, 'id_tienda' => $tiendaId,
                    'abreviatura_moneda' => $codigo, 'nombre_moneda' => $nombre, 'simbolo_moneda' => $simbolo,
                    'es_principal' => $principal, 'tasa_cambio' => $principal ? 1 : null,
                    'decimales' => 2, 'activo' => 'SI', 'creado_por' => $usuario, 'fecha_creacion' => now(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $this->bcv->actualizarMonedas($tiendaId);
        }, 3);
    }
}
