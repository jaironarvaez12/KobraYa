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
        Schema::create('historial_cajas', function (Blueprint $table) {
          


            $table->integer('id_historial_caja')->primary();
            $table->integer('id_caja');
            $table->string('estatus', 100);
            $table->float('dinero_remanente')->nullable();
            $table->float('efectivo_teorico')->nullable();
            $table->float('efectivo_recuento')->nullable();
            $table->float('efectivo_remanente')->nullable();
            $table->float('efectivo_retirado')->nullable();
            $table->float('total_tarjeta')->nullable();
         
           
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            $table->timestamps();
            $table->foreign('id_caja')->references('id_caja')->on('cajas');
          
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historial_cajas');
    }
};
