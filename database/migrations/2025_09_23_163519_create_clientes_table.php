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
        Schema::create('clientes', function (Blueprint $table) {
            $table->integer('id_cliente')->primary();
            $table->integer('id_tienda');
            $table->string('nombre_cliente', 250);
            $table->string('correo', 250);
            $table->string('telefono', 250);
            $table->string('direccion', 250);
            $table->string('pais', 250);
            $table->string('ciudad', 250);
            $table->string('activo', 5);
            $table->date('fecha_nacimiento');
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
        Schema::dropIfExists('clientes');
    }
};
