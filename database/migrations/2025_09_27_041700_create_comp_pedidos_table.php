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
        Schema::create('comp_pedidos', function (Blueprint $table) {
          
            $table->integer('id_pedido')->primary();
            $table->integer('id_tienda');
            $table->integer('id_proveedor');
            $table->integer('id_almacen');
            $table->integer('id_metodo');
            $table->float('descuento');
            $table->float('impuesto');
            $table->float('envio');
            $table->float('total');
            $table->float('cantidad_pago');
            $table->string('estado_pago', 250);
            $table->string('estado_recepcion', 250);
            $table->dateTime('fecha');
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            $table->timestamps();

            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_proveedor')->references('id_proveedor')->on('proveedores');
            $table->foreign('id_metodo')->references('id_metodo')->on('metodos_pagos');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comp_pedidos');
    }
};
