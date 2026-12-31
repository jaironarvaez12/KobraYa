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
        Schema::create('punto_venta_detalles_pagos', function (Blueprint $table) {
            $table->integer('id_venta_detalles_pagos')->primary();
            $table->integer('id_venta');
            $table->integer('id_metodo');
            $table->float('cantidad');

            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            

            $table->timestamps();
            $table->foreign('id_venta')->references('id_venta')->on('punto_venta');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('punto_venta_detalles_pagos');
    }
};
