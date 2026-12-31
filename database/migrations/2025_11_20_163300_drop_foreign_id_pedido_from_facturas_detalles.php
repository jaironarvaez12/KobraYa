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
        $foreignKey = collect(Schema::getForeignKeys('facturas_detalles'))
            ->first(fn (array $key) => in_array('id_pedido', $key['columns'], true));

        if ($foreignKey) {
            Schema::table('facturas_detalles', function (Blueprint $table) use ($foreignKey) {
                $table->dropForeign($foreignKey['name']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $hasForeignKey = collect(Schema::getForeignKeys('facturas_detalles'))
            ->contains(fn (array $key) => in_array('id_pedido', $key['columns'], true));

        if (!$hasForeignKey) {
            Schema::table('facturas_detalles', function (Blueprint $table) {
                $table->foreign('id_pedido')
                    ->references('id_pedido')
                    ->on('comp_pedidos');
            });
        }
    }
};
