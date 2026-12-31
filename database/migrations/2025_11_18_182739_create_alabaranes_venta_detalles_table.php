<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('albaranes_venta_detalles', function (Blueprint $table) {
          $table->integer('id_albaran_detalles')->primary();
            $table->integer('id_albaran_venta');
            $table->integer('id_articulo');
            $table->float('cantidad');
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            $table->timestamps();

            $table->foreign('id_albaran_venta')->references('id_albaran_venta')->on('albaranes_ventas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alabaranes_venta_detalles');
    }
};
