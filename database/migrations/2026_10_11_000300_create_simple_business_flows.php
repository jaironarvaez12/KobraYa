<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_compra', function (Blueprint $table) {
            $table->id();
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->integer('id_almacen');
            $table->string('codigo', 50);
            $table->string('estado', 30)->default('EN_ANALISIS');
            $table->string('motivo', 250);
            $table->date('fecha_requerida')->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->unique(['id_empresa', 'codigo']);
            $table->index(['id_tienda', 'estado']);
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
        });

        Schema::create('solicitudes_compra_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_compra_id')->constrained('solicitudes_compra')->cascadeOnDelete();
            $table->integer('id_articulo');
            $table->decimal('cantidad', 18, 4);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
        });

        Schema::create('ofertas_solicitud_compra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_compra_detalle_id')->constrained('solicitudes_compra_detalles')->cascadeOnDelete();
            $table->integer('id_proveedor');
            $table->char('moneda', 3)->default('VES');
            $table->decimal('precio_unitario', 18, 4);
            $table->decimal('porcentaje_impuesto', 7, 4)->default(0);
            $table->unsignedSmallInteger('dias_entrega')->nullable();
            $table->string('referencia', 100)->nullable();
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->unique(['solicitud_compra_detalle_id', 'id_proveedor'], 'oferta_detalle_proveedor_unique');
            $table->foreign('id_proveedor')->references('id_proveedor')->on('proveedores');
        });

        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->foreignId('solicitud_compra_id')->nullable()->after('id_orden_compra')
                ->constrained('solicitudes_compra')->nullOnDelete();
        });

        Schema::create('ventas_en_espera', function (Blueprint $table) {
            $table->id();
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->integer('id_cliente');
            $table->integer('id_almacen');
            $table->string('nombre', 120);
            $table->json('articulos');
            $table->json('totales');
            $table->string('estado', 20)->default('PENDIENTE');
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->index(['id_tienda', 'estado']);
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_cliente')->references('id_cliente')->on('clientes');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
        });

        Schema::create('despachos_venta', function (Blueprint $table) {
            $table->id();
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->integer('id_venta');
            $table->integer('id_almacen');
            $table->string('codigo', 50);
            $table->string('estado', 20)->default('PROCESADO');
            $table->dateTime('fecha_despacho');
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->unique(['id_tienda', 'id_venta']);
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_venta')->references('id_venta')->on('punto_venta');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
        });

        Schema::create('despachos_venta_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('despacho_venta_id')->constrained('despachos_venta')->cascadeOnDelete();
            $table->integer('id_articulo');
            $table->decimal('cantidad', 18, 4);
            $table->timestamps();

            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
        });

        Schema::create('operaciones_inventario', function (Blueprint $table) {
            $table->id();
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->string('codigo', 50);
            $table->string('tipo', 20);
            $table->integer('id_almacen_origen')->nullable();
            $table->integer('id_almacen_destino')->nullable();
            $table->string('motivo', 250);
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->unique(['id_empresa', 'codigo']);
            $table->index(['id_tienda', 'tipo']);
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_almacen_origen')->references('id_almacen')->on('almacenes');
            $table->foreign('id_almacen_destino')->references('id_almacen')->on('almacenes');
        });

        Schema::create('operaciones_inventario_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operacion_inventario_id')->constrained('operaciones_inventario')->cascadeOnDelete();
            $table->integer('id_articulo');
            $table->decimal('cantidad', 18, 4);
            $table->decimal('stock_anterior_origen', 18, 4)->nullable();
            $table->decimal('stock_nuevo_origen', 18, 4)->nullable();
            $table->decimal('stock_anterior_destino', 18, 4)->nullable();
            $table->decimal('stock_nuevo_destino', 18, 4)->nullable();
            $table->timestamps();

            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operaciones_inventario_detalles');
        Schema::dropIfExists('operaciones_inventario');
        Schema::dropIfExists('despachos_venta_detalles');
        Schema::dropIfExists('despachos_venta');
        Schema::dropIfExists('ventas_en_espera');
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->dropConstrainedForeignId('solicitud_compra_id');
        });
        Schema::dropIfExists('ofertas_solicitud_compra');
        Schema::dropIfExists('solicitudes_compra_detalles');
        Schema::dropIfExists('solicitudes_compra');
    }
};
