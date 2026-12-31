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
        Schema::create('tarifas', function (Blueprint $table) {
            $table->integer('id_tarifa')->primary();
            $table->string('nombre_tarifa', 100);
            $table->float('margen');
            $table->float('redondeo');
            $table->string('ajustar', 100);
            $table->float('menos');
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tarifas');
    }
};
