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
        Schema::create('usuarios_tiendas', function (Blueprint $table) {
            $table->integer('id_usuario_tienda')->primary();
            $table->integer('id_tienda');
            $table->unsignedBigInteger('id_usuario');

            $table->timestamps();
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_usuario')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usuarios_tiendas');
    }
};
