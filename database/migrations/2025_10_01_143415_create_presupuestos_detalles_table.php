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
        Schema::create('presupuestos_detalles', function (Blueprint $table) {
            $table->integer('id_presupuesto_detalles')->primary();
            $table->integer('id_presupuesto');
            $table->integer('id_articulo');
            $table->float('precio');
            $table->float('cantidad');
            $table->float('total');
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            $table->timestamps();
            $table->foreign('id_presupuesto')->references('id_presupuesto')->on('presupuestos');
            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presupuestos_detalles');
    }
};
