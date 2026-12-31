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
        Schema::create('stock_almacenes', function (Blueprint $table) {
            $table->integer('id_almacen');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
            $table->integer('id_articulo');
            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
            $table->float('stock_actual');
            $table->timestamps();
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_almacenes');
    }
};
