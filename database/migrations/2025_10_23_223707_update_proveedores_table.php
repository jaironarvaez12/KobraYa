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
        Schema::table('proveedores', function (Blueprint $table) {
          $table->string('id_documento', 250)->nullable();
          $table->string('tipo', 250)->nullable();
          $table->string('id_serie', 250)->nullable();
          $table->integer('id_metodo')->nullable();
          $table->string('regimen', 250)->nullable();
          $table->string('retencion', 250)->nullable();
          $table->string('telefono2', 250)->nullable();
   
            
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
