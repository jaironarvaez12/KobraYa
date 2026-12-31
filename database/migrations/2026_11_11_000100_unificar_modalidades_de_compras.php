<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('configuraciones_operativas')->where('modo_compras', 'ORDEN')
            ->update(['modo_compras' => 'COMPLETA']);
    }

    public function down(): void
    {
        // Los modos ya unificados no se pueden distinguir de los elegidos después.
    }
};
