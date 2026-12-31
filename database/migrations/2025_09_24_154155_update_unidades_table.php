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
        if (!Schema::hasColumn('unidades', 'id_tienda')) {
            Schema::table('unidades', function (Blueprint $table) {
                $table->integer('id_tienda')->nullable();
                $table->foreign('id_tienda')
                    ->references('id_tienda')
                    ->on('tiendas')
                    ->onUpdate('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
