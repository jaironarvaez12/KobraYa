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
        Schema::create('albaranes_ventas', function (Blueprint $table) {
            $table->integer('id_albaran_venta')->primary();
            $table->integer('id_tienda');
            $table->integer('id_venta');
            $table->integer('id_almacen');
             $table->string('codigo_albaran', 250)->nullable();
          $table->integer('codigo')->nullable();
       
   
            $table->string('estatus', 250);
            $table->dateTime('fecha');
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            $table->timestamps();

            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_venta')->references('id_venta')->on('punto_venta');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alabaranes_venta');
    }
};
