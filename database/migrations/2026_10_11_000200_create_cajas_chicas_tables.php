<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cajas_chicas', function (Blueprint $table) {
            $table->id();
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->string('nombre', 120);
            $table->char('moneda', 3)->default('VES');
            $table->decimal('saldo_actual', 18, 2)->default(0);
            $table->decimal('limite_egreso', 18, 2)->nullable();
            $table->boolean('activa')->default(true);
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->index(['id_empresa', 'id_tienda', 'activa']);
        });

        Schema::create('movimientos_caja_chica', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caja_chica_id')->constrained('cajas_chicas')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->dateTime('fecha');
            $table->string('concepto', 250);
            $table->string('referencia', 100)->nullable();
            $table->decimal('monto', 18, 2);
            $table->decimal('saldo_anterior', 18, 2);
            $table->decimal('saldo_nuevo', 18, 2);
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->index(['caja_chica_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_caja_chica');
        Schema::dropIfExists('cajas_chicas');
    }
};
