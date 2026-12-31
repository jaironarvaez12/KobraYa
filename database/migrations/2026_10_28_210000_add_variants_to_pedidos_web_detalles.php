<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos_web_detalles', function (Blueprint $table) {
            $table->string('variante_color', 120)->nullable()->after('nombre');
            $table->string('variante_talla', 120)->nullable()->after('variante_color');
            $table->index(['pedido_web_id', 'id_articulo'], 'pedidos_web_detalles_pedido_articulo_idx');
            $table->dropUnique('pedidos_web_detalles_pedido_web_id_id_articulo_unique');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_web_detalles', function (Blueprint $table) {
            $table->unique(['pedido_web_id', 'id_articulo']);
            $table->dropIndex('pedidos_web_detalles_pedido_articulo_idx');
            $table->dropColumn(['variante_color', 'variante_talla']);
        });
    }
};
