<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zonas_entrega', function (Blueprint $table) {
            $table->id();
            $table->integer('id_tienda');
            $table->string('nombre', 160);
            $table->decimal('precio', 18, 2)->default(0);
            $table->boolean('activa')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->unique(['id_tienda', 'nombre']);
            $table->index(['id_tienda', 'activa', 'orden']);
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas')->cascadeOnDelete();
        });

        Schema::table('metodos_pagos', function (Blueprint $table) {
            $table->text('datos_pago')->nullable()->after('nombre_metodo');
            $table->boolean('requiere_comprobante')->default(false)->after('datos_pago');
            $table->boolean('visible_web')->default(true)->after('requiere_comprobante');
        });

        Schema::table('pedidos_web', function (Blueprint $table) {
            $table->foreignId('id_zona_entrega')->nullable()->after('tipo_entrega')->constrained('zonas_entrega')->nullOnDelete();
            $table->string('zona_entrega_nombre', 160)->nullable()->after('id_zona_entrega');
            $table->decimal('costo_delivery', 18, 2)->default(0)->after('zona_entrega_nombre');
            $table->text('metodo_pago_datos')->nullable()->after('metodo_pago_nombre');
            $table->string('comprobante_path')->nullable()->after('metodo_pago_datos');
            $table->string('comprobante_nombre_original')->nullable()->after('comprobante_path');
            $table->string('comprobante_mime', 100)->nullable()->after('comprobante_nombre_original');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_web', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_zona_entrega');
            $table->dropColumn([
                'zona_entrega_nombre', 'costo_delivery', 'metodo_pago_datos',
                'comprobante_path', 'comprobante_nombre_original', 'comprobante_mime',
            ]);
        });

        Schema::table('metodos_pagos', function (Blueprint $table) {
            $table->dropColumn(['datos_pago', 'requiere_comprobante', 'visible_web']);
        });

        Schema::dropIfExists('zonas_entrega');
    }
};
