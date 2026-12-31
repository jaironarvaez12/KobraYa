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
        Schema::create('metodos_pagos', function (Blueprint $table) {
            $table->integer('id_metodo')->primary();
             $table->integer('id_tienda');
             $table->string('nombre_metodo', 250);
             $table->string('activo', 250);
             $table->dateTime('fecha_creacion');
             $table->string('creado_por', 100);
             $table->timestamps();
          
             $table->foreign('id_tienda')->references('id_tienda')->on('tiendas')->onUpdate('cascade');   
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metodos_pagos');
    }
};
