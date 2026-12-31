<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['punto_venta_detalles', 'facturas_detalles', 'pedidos_web_detalles'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->decimal('costo_unitario', 20, 6)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['punto_venta_detalles', 'facturas_detalles', 'pedidos_web_detalles'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->dropColumn('costo_unitario'));
        }
    }
};
