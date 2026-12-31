<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ventas_en_espera', function (Blueprint $table) {
            $table->integer('id_cliente')->nullable()->change();
            $table->string('cliente_ocasional', 120)->nullable();
        });
        Schema::table('punto_venta', function (Blueprint $table) {
            $table->string('cliente_ocasional', 120)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('ventas_en_espera')->whereNull('id_cliente')->exists()) {
            throw new LogicException('Hay cuentas de mesa sin cliente registrado. Conserva esta migración para no perder sus datos.');
        }
        Schema::table('ventas_en_espera', function (Blueprint $table) {
            $table->integer('id_cliente')->nullable(false)->change();
            $table->dropColumn('cliente_ocasional');
        });
        Schema::table('punto_venta', fn (Blueprint $table) => $table->dropColumn('cliente_ocasional'));
    }
};
