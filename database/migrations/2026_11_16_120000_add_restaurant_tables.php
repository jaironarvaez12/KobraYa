<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('restaurante_mesas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tienda')->index();
            $table->string('nombre', 60);
            $table->string('zona', 60)->default('Salón');
            $table->unsignedSmallInteger('capacidad')->default(4);
            $table->boolean('activa')->default(true);
            $table->unsignedBigInteger('cuenta_abierta_id')->nullable()->unique();
            $table->timestamps();
            $table->unique(['id_tienda', 'nombre']);
        });
        Schema::table('ventas_en_espera', function (Blueprint $table) {
            $table->foreignId('mesa_id')->nullable()->constrained('restaurante_mesas');
            $table->unsignedInteger('version')->default(1);
            $table->unsignedSmallInteger('comensales')->nullable();
            $table->text('nota_mesa')->nullable();
            $table->string('moneda_mesa', 3)->nullable();
            $table->unsignedBigInteger('venta_mesa_id')->nullable();
            $table->timestamp('cerrada_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ventas_en_espera', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mesa_id');
            $table->dropColumn(['version', 'comensales', 'nota_mesa', 'moneda_mesa', 'venta_mesa_id', 'cerrada_at']);
        });
        Schema::dropIfExists('restaurante_mesas');
    }
};
