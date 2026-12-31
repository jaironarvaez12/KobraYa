<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('metodos_pagos', function (Blueprint $table) {
            $table->json('datos_configurados')->nullable()->after('datos_pago');
        });
    }

    public function down(): void
    {
        Schema::table('metodos_pagos', function (Blueprint $table) {
            $table->dropColumn('datos_configurados');
        });
    }
};
