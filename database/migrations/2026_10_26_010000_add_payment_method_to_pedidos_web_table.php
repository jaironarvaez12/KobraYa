<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos_web', function (Blueprint $table) {
            $table->integer('id_metodo_pago')->nullable()->after('tipo_entrega');
            $table->string('metodo_pago_nombre', 250)->nullable()->after('id_metodo_pago');

            $table->index(['id_tienda', 'id_metodo_pago'], 'pedidos_web_tienda_metodo_idx');
            $table->foreign('id_metodo_pago')
                ->references('id_metodo')
                ->on('metodos_pagos')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_web', function (Blueprint $table) {
            $table->dropForeign(['id_metodo_pago']);
            $table->dropIndex('pedidos_web_tienda_metodo_idx');
            $table->dropColumn(['id_metodo_pago', 'metodo_pago_nombre']);
        });
    }
};
