<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones_operativas', function (Blueprint $table) {
            $table->id('id_configuracion_operativa');
            $table->integer('id_empresa')->unique();
            $table->string('modo_compras', 30)->default('DIRECTA');
            $table->string('modo_ventas', 30)->default('POS');
            $table->boolean('usar_aprobaciones')->default(false);
            $table->boolean('recepcion_automatica_compra_directa')->default(true);
            $table->boolean('despacho_automatico_pos')->default(true);
            $table->timestamps();

            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
        });

        Schema::create('series_documentos', function (Blueprint $table) {
            $table->id('id_serie_documento');
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->string('tipo_documento', 50);
            $table->string('prefijo', 15);
            $table->unsignedSmallInteger('ejercicio');
            $table->unsignedBigInteger('ultimo_numero')->default(0);
            $table->timestamps();

            $table->unique(
                ['id_empresa', 'id_tienda', 'tipo_documento', 'ejercicio'],
                'series_documentos_contexto_unique'
            );
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
        });

        Schema::create('ordenes_compra', function (Blueprint $table) {
            $table->id('id_orden_compra');
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->integer('id_almacen');
            $table->integer('id_proveedor');
            $table->string('codigo', 50);
            $table->string('tipo_compra', 30)->default('ORDEN');
            $table->string('estado', 40)->default('BORRADOR');
            $table->char('moneda', 3)->default('EUR');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('descuento', 18, 2)->default(0);
            $table->decimal('impuesto', 18, 2)->default(0);
            $table->decimal('envio', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->text('observaciones')->nullable();
            $table->dateTime('fecha_emision')->nullable();
            $table->foreignId('creado_por')->constrained('users');
            $table->foreignId('aprobada_por')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['id_empresa', 'codigo'], 'ordenes_compra_empresa_codigo_unique');
            $table->index(['id_tienda', 'estado']);
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
            $table->foreign('id_proveedor')->references('id_proveedor')->on('proveedores');
        });

        Schema::create('ordenes_compra_detalles', function (Blueprint $table) {
            $table->id('id_orden_compra_detalle');
            $table->foreignId('id_orden_compra')
                ->constrained('ordenes_compra', 'id_orden_compra')
                ->cascadeOnDelete();
            $table->integer('id_articulo');
            $table->string('descripcion', 250);
            $table->decimal('cantidad', 18, 4);
            $table->decimal('cantidad_recibida', 18, 4)->default(0);
            $table->decimal('precio_unitario', 18, 4);
            $table->decimal('porcentaje_impuesto', 7, 4)->default(0);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('impuesto', 18, 2)->default(0);
            $table->decimal('total', 18, 2);
            $table->timestamps();

            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
        });

        Schema::create('recepciones_compra', function (Blueprint $table) {
            $table->id('id_recepcion_compra');
            $table->foreignId('id_orden_compra')
                ->constrained('ordenes_compra', 'id_orden_compra');
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->integer('id_almacen');
            $table->integer('id_proveedor');
            $table->string('codigo', 50);
            $table->string('estado', 30)->default('BORRADOR');
            $table->dateTime('fecha_recepcion')->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('creado_por')->constrained('users');
            $table->foreignId('confirmado_por')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['id_empresa', 'codigo'], 'recepciones_compra_empresa_codigo_unique');
            $table->index(['id_tienda', 'estado']);
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
            $table->foreign('id_proveedor')->references('id_proveedor')->on('proveedores');
        });

        Schema::create('recepciones_compra_detalles', function (Blueprint $table) {
            $table->id('id_recepcion_compra_detalle');
            $table->foreignId('id_recepcion_compra')
                ->constrained('recepciones_compra', 'id_recepcion_compra')
                ->cascadeOnDelete();
            $table->foreignId('id_orden_compra_detalle')
                ->constrained('ordenes_compra_detalles', 'id_orden_compra_detalle');
            $table->integer('id_articulo');
            $table->decimal('cantidad', 18, 4);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
        });

        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id('id_movimiento_inventario');
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->integer('id_almacen');
            $table->integer('id_articulo');
            $table->string('tipo', 50);
            $table->string('direccion', 10);
            $table->decimal('cantidad', 18, 4);
            $table->decimal('stock_anterior', 18, 4);
            $table->decimal('stock_nuevo', 18, 4);
            $table->string('origen_tipo', 80);
            $table->unsignedBigInteger('origen_id');
            $table->unsignedBigInteger('origen_detalle_id');
            $table->text('descripcion')->nullable();
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();

            $table->unique(
                ['origen_tipo', 'origen_detalle_id'],
                'movimientos_inventario_origen_unique'
            );
            $table->index(['id_almacen', 'id_articulo', 'created_at'], 'movimientos_inventario_stock_idx');
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
        });

        Schema::table('stock_almacenes', function (Blueprint $table) {
            $table->decimal('stock_actual', 18, 4)->change();
            $table->unique(['id_almacen', 'id_articulo'], 'stock_almacenes_almacen_articulo_unique');
        });
    }

    public function down(): void
    {
        Schema::table('stock_almacenes', function (Blueprint $table) {
            $table->dropUnique('stock_almacenes_almacen_articulo_unique');
            $table->float('stock_actual')->change();
        });

        Schema::dropIfExists('movimientos_inventario');
        Schema::dropIfExists('recepciones_compra_detalles');
        Schema::dropIfExists('recepciones_compra');
        Schema::dropIfExists('ordenes_compra_detalles');
        Schema::dropIfExists('ordenes_compra');
        Schema::dropIfExists('series_documentos');
        Schema::dropIfExists('configuraciones_operativas');
    }
};
