<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuraciones_operativas', function (Blueprint $t) {
            $t->boolean('igtf_activo')->default(false);
            $t->decimal('igtf_porcentaje', 6, 3)->default(3);
        });
        Schema::table('metodos_pagos', fn (Blueprint $t) => $t->boolean('aplica_igtf')->default(false));
        foreach (['punto_venta', 'facturas', 'pedidos_web', 'punto_venta_detalles_pagos', 'facturas_detalles_pagos', 'movimientos_cartera'] as $tabla) {
            Schema::table($tabla, function (Blueprint $t) {
                $t->decimal('igtf_base', 20, 2)->default(0);
                $t->decimal('igtf_porcentaje', 6, 3)->default(0);
                $t->decimal('igtf_monto', 20, 2)->default(0);
            });
        }
        Schema::create('componentes_productos', function (Blueprint $t) {
            $t->id(); $t->integer('id_tienda')->index(); $t->integer('id_compuesto'); $t->integer('id_componente');
            $t->decimal('cantidad', 16, 4); $t->timestamps(); $t->unique(['id_compuesto', 'id_componente']);
        });
        Schema::create('consumos_compuestos', function (Blueprint $t) {
            $t->id(); $t->integer('id_tienda')->index(); $t->integer('id_almacen'); $t->integer('id_compuesto');
            $t->integer('id_componente'); $t->decimal('cantidad', 20, 4); $t->string('origen_tipo', 12);
            $t->unsignedBigInteger('origen_id'); $t->unsignedBigInteger('detalle_id');
            $t->boolean('restaurado')->default(false); $t->unsignedBigInteger('creado_por'); $t->timestamps();
            $t->index(['origen_tipo', 'origen_id', 'detalle_id']);
        });
        Schema::create('gastos_fijos', function (Blueprint $t) {
            $t->id(); $t->integer('id_empresa'); $t->integer('id_tienda')->index(); $t->string('concepto', 180);
            $t->string('categoria', 80); $t->string('moneda', 3); $t->decimal('monto', 20, 2); $t->unsignedTinyInteger('dia_vencimiento')->default(1);
            $t->boolean('activo')->default(true); $t->unsignedBigInteger('creado_por'); $t->timestamps();
        });
        Schema::create('gastos_operativos', function (Blueprint $t) {
            $t->id(); $t->integer('id_empresa'); $t->integer('id_tienda')->index();
            $t->foreignId('gasto_fijo_id')->nullable()->constrained('gastos_fijos'); $t->string('periodo', 7)->nullable();
            $t->string('tipo', 8); $t->string('concepto', 180); $t->string('categoria', 80);
            $t->string('moneda', 3); $t->decimal('monto', 20, 2); $t->date('fecha'); $t->date('fecha_vencimiento');
            $t->string('estado', 12)->default('PENDIENTE'); $t->string('origen_pago', 12)->nullable();
            $t->unsignedBigInteger('cuenta_bancaria_id')->nullable(); $t->unsignedBigInteger('caja_chica_id')->nullable();
            $t->unsignedBigInteger('movimiento_caja_id')->nullable(); $t->dateTime('pagado_en')->nullable();
            $t->string('referencia', 120)->nullable(); $t->string('observaciones', 1000)->nullable();
            $t->unsignedBigInteger('creado_por'); $t->unsignedBigInteger('pagado_por')->nullable();
            $t->unsignedBigInteger('anulado_por')->nullable(); $t->dateTime('anulado_en')->nullable(); $t->timestamps();
            $t->uuid('clave_alta')->nullable()->unique(); $t->unique(['gasto_fijo_id', 'periodo']);
            $t->index(['id_tienda', 'fecha', 'estado']);
        });
        Schema::create('perfiles_clientes_crm', function (Blueprint $t) {
            $t->id(); $t->integer('id_tienda')->index(); $t->integer('id_cliente'); $t->string('estado', 15)->default('NUEVO');
            $t->string('etiquetas', 300)->nullable(); $t->boolean('consentimiento')->default(false);
            $t->dateTime('consentimiento_en')->nullable(); $t->unsignedBigInteger('actualizado_por');
            $t->dateTime('proximo_contacto')->nullable(); $t->timestamps(); $t->unique(['id_tienda', 'id_cliente']);
        });
        Schema::create('seguimientos_clientes', function (Blueprint $t) {
            $t->id(); $t->integer('id_tienda')->index(); $t->integer('id_cliente'); $t->string('canal', 15);
            $t->string('nota', 2000); $t->dateTime('fecha'); $t->unsignedBigInteger('creado_por'); $t->timestamps();
        });
        Schema::create('campanas_marketing', function (Blueprint $t) {
            $t->id(); $t->integer('id_tienda')->index(); $t->string('nombre', 150); $t->string('canal', 10);
            $t->string('estado_cliente', 15)->nullable(); $t->string('etiqueta', 80)->nullable();
            $t->unsignedInteger('dias_sin_compra')->nullable(); $t->text('mensaje'); $t->string('estado', 12)->default('BORRADOR');
            $t->unsignedBigInteger('creado_por'); $t->dateTime('preparada_en')->nullable(); $t->timestamps();
        });
        Schema::create('destinatarios_campana', function (Blueprint $t) {
            $t->id(); $t->foreignId('campana_id')->constrained('campanas_marketing'); $t->integer('id_cliente');
            $t->string('nombre', 250); $t->string('contacto', 250); $t->string('estado', 15)->default('PENDIENTE');
            $t->unsignedBigInteger('gestionado_por')->nullable(); $t->dateTime('gestionado_en')->nullable(); $t->timestamps();
            $t->unique(['campana_id', 'id_cliente']);
        });
    }

    public function down(): void
    {
        foreach (['destinatarios_campana', 'campanas_marketing', 'seguimientos_clientes', 'perfiles_clientes_crm', 'gastos_operativos', 'gastos_fijos', 'consumos_compuestos', 'componentes_productos'] as $tabla) Schema::dropIfExists($tabla);
        foreach (['punto_venta', 'facturas', 'pedidos_web', 'punto_venta_detalles_pagos', 'facturas_detalles_pagos', 'movimientos_cartera'] as $tabla) Schema::table($tabla, fn (Blueprint $t) => $t->dropColumn(['igtf_base', 'igtf_porcentaje', 'igtf_monto']));
        Schema::table('metodos_pagos', fn (Blueprint $t) => $t->dropColumn('aplica_igtf'));
        Schema::table('configuraciones_operativas', fn (Blueprint $t) => $t->dropColumn(['igtf_activo', 'igtf_porcentaje']));
    }
};
