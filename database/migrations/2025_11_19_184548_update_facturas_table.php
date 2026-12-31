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
         Schema::table('facturas', function (Blueprint $table) {
   
             $table->string('origen')->change();
            $table->float('impuesto')->nullable();
            $table->float('envio')->nullable();
            $table->float('descuento')->nullable();
            $table->float('total')->nullable();
          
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
