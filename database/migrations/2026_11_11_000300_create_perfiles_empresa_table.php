<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perfiles_empresa', function (Blueprint $table) {
            $table->id();
            $table->integer('id_empresa');
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreignId('role_id')->constrained('roles');
            $table->json('permisos');
            $table->foreignId('actualizado_por')->constrained('users');
            $table->timestamps();
            $table->unique(['id_empresa', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perfiles_empresa');
    }
};
