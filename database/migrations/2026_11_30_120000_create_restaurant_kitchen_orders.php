<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('comandas_restaurante', function (Blueprint $table) {
            $table->id();
            $table->integer('id_tienda');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreignId('cuenta_id')->constrained('ventas_en_espera');
            $table->uuid('clave_envio')->unique();
            $table->string('mesa', 60);
            $table->string('zona', 60);
            $table->string('tipo', 20)->default('CONSUMO');
            $table->string('estado', 20)->default('PENDIENTE');
            $table->unsignedInteger('version')->default(1);
            $table->json('lineas');
            $table->text('nota_mesa')->nullable();
            $table->foreignId('creado_por')->constrained('users');
            $table->foreignId('actualizado_por')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['id_tienda', 'estado']);
            $table->index(['cuenta_id', 'id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('comandas_restaurante');
    }
};
