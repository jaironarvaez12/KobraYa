<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['fiscal', 'impuestos', 'tarifas', 'grupos_clientes'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasColumn($tableName, 'id_tienda')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->integer('id_tienda')->nullable()->index();
                });
            }
        }

        if (! Schema::hasColumn('usuarios_tiendas', 'activo')) {
            Schema::table('usuarios_tiendas', function (Blueprint $table) {
                $table->string('activo', 2)->default('SI')->index();
            });
        }

        // Transición no destructiva: el sistema existente tiene una sede principal.
        // Sus catálogos actuales quedan asociados a esa sede; no se eliminan ni se duplican.
        $primeraTienda = DB::table('tiendas')->orderBy('id_tienda')->value('id_tienda');
        if ($primeraTienda !== null) {
            foreach (self::TABLES as $tableName) {
                DB::table($tableName)->whereNull('id_tienda')->update(['id_tienda' => $primeraTienda]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('usuarios_tiendas', 'activo')) {
            Schema::table('usuarios_tiendas', function (Blueprint $table) {
                $table->dropIndex(['activo']);
                $table->dropColumn('activo');
            });
        }

        foreach (array_reverse(self::TABLES) as $tableName) {
            if (Schema::hasColumn($tableName, 'id_tienda')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropIndex(['id_tienda']);
                    $table->dropColumn('id_tienda');
                });
            }
        }
    }
};
