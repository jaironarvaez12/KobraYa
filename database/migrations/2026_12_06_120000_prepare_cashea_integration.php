<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('integraciones_cashea', function (Blueprint $t) {
            $t->id();
            $t->integer('id_tienda');
            $t->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $t->unsignedInteger('id_empresa')->index();
            $t->string('ambiente', 15);
            $t->boolean('afiliacion_confirmada')->default(false);
            $t->string('comercio_id', 150)->nullable();
            $t->string('sucursal_id', 150)->nullable();
            $t->string('punto_venta_id', 150)->nullable();
            $t->text('api_key')->nullable();
            $t->foreignId('cuenta_liquidacion_id')->nullable()->constrained('cuentas_bancarias')->nullOnDelete();
            $t->foreignId('creado_por')->constrained('users');
            $t->foreignId('actualizado_por')->constrained('users');
            $t->timestamps();
            $t->unique(['id_tienda', 'ambiente']);
        });
        Schema::create('operaciones_cashea', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('integracion_cashea_id')->constrained('integraciones_cashea');
            $t->integer('id_tienda')->index();
            $t->unsignedInteger('id_empresa')->index();
            $t->string('ambiente', 15);
            $t->boolean('simulada')->default(true);
            $t->uuid('clave_idempotencia');
            $t->string('huella', 64);
            $t->string('estado', 20)->default('PENDIENTE');
            $t->unsignedInteger('version')->default(1);
            $t->string('moneda', 3)->default('USD');
            $t->decimal('monto_total', 18, 2);
            $t->decimal('monto_inicial', 18, 2);
            $t->decimal('monto_financiado', 18, 2);
            $t->decimal('tasa_bcv', 20, 8)->nullable();
            $t->date('fecha_tasa_bcv')->nullable();
            $t->string('referencia_proveedor', 200)->nullable();
            $t->string('origen_tipo', 30)->default('SIMULADOR');
            $t->unsignedBigInteger('origen_id')->nullable();
            $t->text('snapshot')->nullable();
            $t->foreignId('creado_por')->constrained('users');
            $t->foreignId('actualizado_por')->constrained('users');
            $t->timestamp('resuelta_at')->nullable();
            $t->timestamps();
            $t->unique(['id_tienda', 'ambiente', 'clave_idempotencia'], 'cashea_operacion_idempotencia');
            $t->index(['id_tienda', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operaciones_cashea');
        Schema::dropIfExists('integraciones_cashea');
    }
};
