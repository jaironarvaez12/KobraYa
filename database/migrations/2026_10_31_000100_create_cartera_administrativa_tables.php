<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas_cobrar', function (Blueprint $table) {
            $table->id();
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->integer('id_cliente');
            $table->string('origen_tipo', 30)->default('MANUAL');
            $table->unsignedBigInteger('origen_id')->nullable();
            $table->string('numero_documento', 80);
            $table->date('fecha_emision');
            $table->date('fecha_vencimiento');
            $table->char('moneda', 3)->default('VES');
            $table->decimal('tasa_cambio', 20, 8)->default(1);
            $table->decimal('monto_original', 18, 2);
            $table->decimal('saldo', 18, 2);
            $table->string('estado', 20)->default('PENDIENTE');
            $table->text('descripcion')->nullable();
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->unique(['id_tienda', 'origen_tipo', 'origen_id'], 'cxc_origen_unique');
            $table->index(['id_tienda', 'estado', 'fecha_vencimiento'], 'cxc_tienda_estado_vencimiento_idx');
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_cliente')->references('id_cliente')->on('clientes');
        });

        Schema::create('cuentas_pagar', function (Blueprint $table) {
            $table->id();
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->integer('id_proveedor');
            $table->string('origen_tipo', 30)->default('MANUAL');
            $table->unsignedBigInteger('origen_id')->nullable();
            $table->string('numero_documento', 80);
            $table->date('fecha_emision');
            $table->date('fecha_vencimiento');
            $table->char('moneda', 3)->default('VES');
            $table->decimal('tasa_cambio', 20, 8)->default(1);
            $table->decimal('monto_original', 18, 2);
            $table->decimal('saldo', 18, 2);
            $table->string('estado', 20)->default('PENDIENTE');
            $table->text('descripcion')->nullable();
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->unique(['id_tienda', 'origen_tipo', 'origen_id'], 'cxp_origen_unique');
            $table->index(['id_tienda', 'estado', 'fecha_vencimiento'], 'cxp_tienda_estado_vencimiento_idx');
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_proveedor')->references('id_proveedor')->on('proveedores');
        });

        Schema::create('movimientos_cartera', function (Blueprint $table) {
            $table->id();
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->foreignId('cuenta_cobrar_id')->nullable()->constrained('cuentas_cobrar')->cascadeOnDelete();
            $table->foreignId('cuenta_pagar_id')->nullable()->constrained('cuentas_pagar')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->dateTime('fecha');
            $table->char('moneda', 3);
            $table->decimal('tasa_cambio', 20, 8)->default(1);
            $table->decimal('monto', 18, 2);
            $table->decimal('saldo_anterior', 18, 2);
            $table->decimal('saldo_nuevo', 18, 2);
            $table->integer('id_metodo')->nullable();
            $table->string('referencia', 120)->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('movimiento_reversado_id')->nullable()->unique()->constrained('movimientos_cartera');
            $table->uuid('clave_idempotencia')->unique();
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->index(['id_tienda', 'fecha'], 'movimientos_cartera_tienda_fecha_idx');
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_metodo')->references('id_metodo')->on('metodos_pagos');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_cartera');
        Schema::dropIfExists('cuentas_pagar');
        Schema::dropIfExists('cuentas_cobrar');
    }
};
