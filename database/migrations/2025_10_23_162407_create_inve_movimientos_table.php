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
        Schema::create('inve_movimientos', function (Blueprint $table) {
             $table->bigInteger('id_movimiento')->primary();
            $table->integer('id_articulo');
            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
            $table->integer('id_unidad');
            $table->foreign('id_unidad')->references('id_unidad')->on('unidades');
            $table->float('total_unidad');
            $table->float('cantidad');
            $table->integer('id_almacen');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
            $table->integer('origen');
            $table->string('tipo')->nullable();
            $table->float('entrada');
            $table->float('salida');
            $table->dateTime('fecha');
            $table->string('estatus', 50);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inve_movimientos');
    }
};
