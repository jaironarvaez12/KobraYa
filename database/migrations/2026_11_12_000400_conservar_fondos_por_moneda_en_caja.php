<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('historial_cajas', fn (Blueprint $table) => $table->json('fondos_apertura')->nullable());
    }

    public function down(): void
    {
        Schema::table('historial_cajas', fn (Blueprint $table) => $table->dropColumn('fondos_apertura'));
    }
};
