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
        Schema::create('fiscal', function (Blueprint $table) {
            $table->integer('id_fiscal')->primary();
            $table->string('nombre', 100);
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
        Schema::dropIfExists('fiscal');
    }
};
