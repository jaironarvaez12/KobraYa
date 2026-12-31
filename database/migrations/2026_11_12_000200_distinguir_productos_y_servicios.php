<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articulos', fn (Blueprint $table) => $table->string('tipo_articulo', 16)->default('PRODUCTO'));
        foreach (['punto_venta_detalles', 'facturas_detalles', 'pedidos_web_detalles'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->string('tipo_articulo', 16)->default('PRODUCTO'));
        }
    }

    public function down(): void
    {
        foreach (['articulos', 'punto_venta_detalles', 'facturas_detalles', 'pedidos_web_detalles'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->dropColumn('tipo_articulo'));
        }
    }
};
