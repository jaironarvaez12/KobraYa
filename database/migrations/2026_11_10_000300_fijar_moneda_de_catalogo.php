<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tiendas', function (Blueprint $table) {
            $table->string('moneda_catalogo', 10)->nullable();
        });

        DB::table('tiendas')->select('id_tienda')->chunkById(100, function ($tiendas) {
            foreach ($tiendas as $tienda) {
                $id = $tienda->id_tienda;
                $principal = DB::table('monedas')->where('id_tienda', $id)
                    ->where('es_principal', true)->where('activo', 'SI')->value('abreviatura_moneda');
                // El escaparate anterior mostraba los importes almacenados directamente en su moneda.
                // Si ya publicaba productos, conservar esa denominación evita cambiar sus precios.
                $publicados = DB::table('articulos')->where('id_tienda', $id)
                    ->where('web', 'SI')->where('activo', 'SI')->where('estatus', 'ACTIVO')->exists();
                $web = $publicados ? DB::table('tienda_web_configuraciones')->where('id_tienda', $id)
                    ->where('activa', true)->value('moneda') : null;
                DB::table('tiendas')->where('id_tienda', $id)->update([
                    'moneda_catalogo' => strtoupper($web ?: $principal ?: 'VES'),
                ]);
            }
        }, 'id_tienda');
    }

    public function down(): void
    {
        throw new LogicException('La moneda del catálogo protege la denominación de los precios guardados.');
    }
};
