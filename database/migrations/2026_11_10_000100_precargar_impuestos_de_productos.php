<?php

use App\Services\ImpuestosIniciales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $catalogo = app(ImpuestosIniciales::class);
        DB::table('tiendas')->select('id_tienda', 'creado_por')->chunkById(100, function ($tiendas) use ($catalogo) {
            foreach ($tiendas as $tienda) {
                $catalogo->crearPara((int) $tienda->id_tienda, (string) $tienda->creado_por);
            }
        }, 'id_tienda');
    }

    public function down(): void
    {
        // Los impuestos pueden estar asignados a productos. Se conservan al revertir.
    }
};
