<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('presupuestos', 'estatus')) {
            Schema::table('presupuestos', function (Blueprint $table) {
                $table->string('estatus', 20)->default('GENERADO');
            });
        }
    }

    public function down(): void
    {
        // Conservar el estado de los presupuestos si se revierte el despliegue.
    }
};
