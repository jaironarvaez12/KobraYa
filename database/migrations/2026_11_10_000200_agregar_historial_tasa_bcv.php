<?php

use App\Services\MonedasBase;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DOCUMENTOS = ['punto_venta', 'comp_pedidos', 'ordenes_compra', 'pedidos_web', 'facturas'];

    public function up(): void
    {
        Schema::create('tasas_bcv', function (Blueprint $table) {
            $table->date('fecha_valor')->primary();
            $table->decimal('bs_por_usd', 20, 8);
            $table->dateTime('verificada_en');
            $table->string('fuente');
        });

        Schema::table('monedas', function (Blueprint $table) {
            $table->decimal('tasa_cambio', 20, 8)->nullable()->default(null)->change();
        });

        foreach (self::DOCUMENTOS as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->string('moneda_operacion', 3)->nullable();
                $table->decimal('bcv_bs_por_usd', 20, 8)->nullable();
                $table->date('bcv_fecha_valor')->nullable();
            });
        }

        $monedas = app(MonedasBase::class);
        DB::table('tiendas')->select('id_tienda', 'creado_por')->chunkById(100, function ($tiendas) use ($monedas) {
            foreach ($tiendas as $tienda) {
                $monedas->crearPara((int) $tienda->id_tienda, (string) $tienda->creado_por);
            }
        }, 'id_tienda');
    }

    public function down(): void
    {
        throw new LogicException('El historial de tasas forma parte de los documentos guardados.');
    }
};
