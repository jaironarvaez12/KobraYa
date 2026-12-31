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
        Schema::create('presupuestos', function (Blueprint $table) {
           $table->integer('id_presupuesto')->primary();
            $table->integer('id_tienda');
            $table->integer('id_cliente');
            $table->integer('id_almacen');
            $table->integer('id_metodo');
            $table->float('descuento');
            $table->float('impuesto');
            $table->float('envio');
            $table->float('total');
   
            $table->dateTime('fecha');
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            $table->timestamps();

            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_cliente')->references('id_cliente')->on('clientes');
            $table->foreign('id_metodo')->references('id_metodo')->on('metodos_pagos');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presupuestos');
    }
};
