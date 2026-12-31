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
        Schema::create('cajas', function (Blueprint $table) {
            $table->integer('id_caja')->primary();
            $table->string('nombre_caja', 100);
            $table->integer('id_tienda');
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            $table->timestamps();
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cajas');
    }
};
