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
        Schema::create('punto_venta', function (Blueprint $table) {
            $table->integer('id_venta')->primary();
            $table->integer('id_tienda');
            $table->integer('id_cliente');
            $table->integer('id_almacen');
            $table->float('subtotal');
            $table->float('descuento');
            $table->float('impuesto');
            $table->float('envio');
            $table->float('total');
            $table->string('estado_pago', 250);
            $table->float('total_pagado');
            $table->float('por_pagar');
            $table->string('estatus', 250);
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            

            $table->timestamps();
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_cliente')->references('id_cliente')->on('clientes');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('punto_venta');
    }
};
