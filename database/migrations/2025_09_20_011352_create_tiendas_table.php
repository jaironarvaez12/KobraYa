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
        Schema::create('tiendas', function (Blueprint $table) {
           $table->integer('id_tienda')->primary();
           $table->integer('id_empresa');
             $table->string('nombre', 250);
             $table->string('direccion', 250);
             $table->string('direccion_2', 250)->nullable();
             $table->string('codigo_postal', 50);
             $table->string('poblacion', 250);
             $table->string('provincia', 250);
             $table->string('telefono', 250);
             $table->string('telefono_2', 250)->nullable();
             $table->string('correo', 250)->nullable();
             $table->string('imagen', 300)->nullable();
             $table->dateTime('fecha_creacion');
             $table->string('creado_por', 100);
             $table->timestamps();
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tiendas');
    }
};
