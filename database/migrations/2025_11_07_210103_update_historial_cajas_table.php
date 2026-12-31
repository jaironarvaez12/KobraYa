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
         Schema::table('historial_cajas', function (Blueprint $table) {
            $table->float('total_efectivo')->nullable();
            $table->float('total_otros')->nullable();
            $table->float('total_ventas')->nullable();
            $table->float('total_contado')->nullable();
            $table->float('diferencia')->nullable();
          
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
