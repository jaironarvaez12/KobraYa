<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas_bancarias', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_empresa');
            $table->unsignedInteger('id_tienda')->index();
            $table->string('nombre', 100);
            $table->string('banco', 120);
            $table->string('numero', 80)->nullable();
            $table->string('titular', 150)->nullable();
            $table->string('moneda', 3);
            $table->uuid('clave_alta')->nullable()->unique();
            $table->decimal('saldo', 20, 2)->default(0);
            $table->boolean('activa')->default(true);
            $table->unsignedBigInteger('creado_por');
            $table->timestamps();
        });
        Schema::create('movimientos_bancarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_bancaria_id')->constrained('cuentas_bancarias');
            $table->unsignedInteger('id_empresa');
            $table->unsignedInteger('id_tienda')->index();
            $table->string('tipo', 40);
            $table->string('direccion', 8);
            $table->decimal('monto', 20, 2);
            $table->decimal('saldo_anterior', 20, 2);
            $table->decimal('saldo_nuevo', 20, 2);
            $table->string('moneda_origen', 3)->nullable();
            $table->decimal('monto_origen', 20, 2)->nullable();
            $table->decimal('tasa_aplicada', 20, 8)->nullable();
            $table->string('referencia', 120)->nullable();
            $table->string('descripcion', 600);
            $table->string('origen_tipo', 40)->nullable();
            $table->unsignedBigInteger('origen_id')->nullable();
            $table->uuid('transferencia_id')->nullable()->index();
            $table->unsignedBigInteger('reverso_de_id')->nullable()->unique();
            $table->string('clave_idempotencia', 150)->unique();
            $table->unsignedBigInteger('creado_por');
            $table->timestamps();
            $table->index(['id_tienda', 'origen_tipo', 'origen_id']);
        });
        Schema::table('metodos_pagos', fn (Blueprint $table) => $table->foreignId('cuenta_bancaria_id')->nullable()->constrained('cuentas_bancarias'));
        foreach (['punto_venta_detalles_pagos', 'facturas_detalles_pagos', 'movimientos_cartera'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->string('tipo_cobro', 12)->nullable();
                $table->unsignedBigInteger('cuenta_bancaria_id')->nullable();
            });
        }
        Schema::table('movimientos_cartera', fn (Blueprint $table) => $table->integer('id_historial_caja')->nullable()->index());
        Schema::table('historial_cajas', function (Blueprint $table) {
            $table->string('moneda_apertura', 3)->nullable();
            $table->json('resumen_cierre')->nullable();
            $table->dateTime('cerrada_en')->nullable();
            $table->unsignedBigInteger('cerrada_por')->nullable();
            $table->string('observaciones_cierre', 1000)->nullable();
            $table->string('revision_cierre', 15)->nullable()->index();
            $table->unsignedBigInteger('revisada_por')->nullable();
            $table->dateTime('revisada_en')->nullable();
            $table->string('nota_revision', 1000)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('historial_cajas', fn (Blueprint $table) => $table->dropColumn(['moneda_apertura', 'resumen_cierre', 'cerrada_en', 'cerrada_por', 'observaciones_cierre', 'revision_cierre', 'revisada_por', 'revisada_en', 'nota_revision']));
        Schema::table('movimientos_cartera', fn (Blueprint $table) => $table->dropColumn('id_historial_caja'));
        foreach (['punto_venta_detalles_pagos', 'facturas_detalles_pagos', 'movimientos_cartera'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->dropColumn(['tipo_cobro', 'cuenta_bancaria_id']));
        }
        Schema::table('metodos_pagos', fn (Blueprint $table) => $table->dropConstrainedForeignId('cuenta_bancaria_id'));
        Schema::dropIfExists('movimientos_bancarios');
        Schema::dropIfExists('cuentas_bancarias');
    }
};
