<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->integer('id_empresa')->primary();
            $table->string('nombre', 250);
            $table->string('razon_social', 250);
            $table->string('direccion', 250);
            $table->string('direccion_2', 250)->nullable();
            $table->string('codigo_postal', 50);
            $table->string('poblacion', 250);
            $table->string('provincia', 250);
            $table->string('correo', 250)->nullable();
            $table->string('nif', 100);
            $table->string('pagina_web', 250)->nullable();
            $table->string('telefono', 250);
            $table->string('imagen', 300)->nullable();
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresas');
    }
};
