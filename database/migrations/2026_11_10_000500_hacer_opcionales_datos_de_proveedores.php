<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proveedores', function (Blueprint $table) {
            foreach (['correo', 'telefono', 'pais', 'ciudad'] as $campo) {
                $table->string($campo, 250)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        if (DB::table('proveedores')->whereNull('correo')->orWhereNull('telefono')
            ->orWhereNull('pais')->orWhereNull('ciudad')->exists()) {
            throw new LogicException('Hay proveedores registrados sin datos opcionales.');
        }

        Schema::table('proveedores', function (Blueprint $table) {
            foreach (['correo', 'telefono', 'pais', 'ciudad'] as $campo) {
                $table->string($campo, 250)->nullable(false)->change();
            }
        });
    }
};
