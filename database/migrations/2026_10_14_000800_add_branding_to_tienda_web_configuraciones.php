<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tienda_web_configuraciones', function (Blueprint $table) {
            $table->string('tema', 30)->default('MODERNO')->after('activa');
            $table->string('color_secundario', 7)->nullable()->after('tema');
            $table->string('color_fondo', 7)->nullable()->after('color_secundario');
            $table->string('color_texto', 7)->nullable()->after('color_fondo');
            $table->string('mensaje_superior', 160)->nullable()->after('descripcion');
            $table->string('cta_texto', 60)->nullable()->after('mensaje_superior');
        });
    }

    public function down(): void
    {
        Schema::table('tienda_web_configuraciones', function (Blueprint $table) {
            $table->dropColumn([
                'tema',
                'color_secundario',
                'color_fondo',
                'color_texto',
                'mensaje_superior',
                'cta_texto',
            ]);
        });
    }
};
