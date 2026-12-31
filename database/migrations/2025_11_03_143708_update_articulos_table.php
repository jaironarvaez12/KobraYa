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
          Schema::table('articulos', function (Blueprint $table) {
   
          $table->string('codigo_barra', 250)->nullable();
          $table->string('referencia', 250)->nullable();
        
          $table->integer('tipo_iva')->nullable();
          $table->string('material', 2)->nullable();
          $table->string('web', 2)->nullable();
          $table->string('color', 250)->nullable();
          $table->string('tamaño', 250)->nullable();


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
