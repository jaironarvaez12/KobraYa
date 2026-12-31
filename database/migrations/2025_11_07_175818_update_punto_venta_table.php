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
        Schema::table('punto_venta', function (Blueprint $table) {
          $table->integer('id_historial_caja')->nullable();
             $table->foreign('id_historial_caja')->references('id_historial_caja')->on('historial_cajas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
