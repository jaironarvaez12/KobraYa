<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            foreach (['correo', 'telefono', 'pais', 'ciudad'] as $campo) {
                $table->string($campo, 250)->nullable()->change();
            }
            $table->date('fecha_nacimiento')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('clientes')->whereNull('correo')->orWhereNull('telefono')
            ->orWhereNull('pais')->orWhereNull('ciudad')->orWhereNull('fecha_nacimiento')->exists()) {
            throw new LogicException('Hay clientes registrados sin datos opcionales.');
        }

        Schema::table('clientes', function (Blueprint $table) {
            foreach (['correo', 'telefono', 'pais', 'ciudad'] as $campo) {
                $table->string($campo, 250)->nullable(false)->change();
            }
            $table->date('fecha_nacimiento')->nullable(false)->change();
        });
    }
};
