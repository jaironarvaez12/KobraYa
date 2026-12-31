<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monedas', function (Blueprint $table) {
            $table->decimal('tasa_cambio', 20, 8)->default(1)->after('simbolo_moneda');
            $table->boolean('es_principal')->default(false)->after('tasa_cambio');
            $table->unsignedTinyInteger('decimales')->default(2)->after('es_principal');
            $table->unique(['id_tienda', 'abreviatura_moneda'], 'monedas_tienda_codigo_unique');
            $table->index(['id_tienda', 'activo'], 'monedas_tienda_activo_idx');
        });
    }

    public function down(): void
    {
        Schema::table('monedas', function (Blueprint $table) {
            $table->dropUnique('monedas_tienda_codigo_unique');
            $table->dropIndex('monedas_tienda_activo_idx');
            $table->dropColumn(['tasa_cambio', 'es_principal', 'decimales']);
        });
    }
};
