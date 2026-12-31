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
        Schema::create('punto_venta_detalles', function (Blueprint $table) {
            $table->integer('id_venta_detalles')->primary();
            $table->integer('id_venta');
            $table->integer('id_articulo');
            $table->float('precio');
            $table->float('cantidad');
            $table->float('total');
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            

            $table->timestamps();
            $table->foreign('id_venta')->references('id_venta')->on('punto_venta');
            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('punto_venta_detalles');
    }
};
