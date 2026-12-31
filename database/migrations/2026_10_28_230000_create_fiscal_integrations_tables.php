<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proveedores_fiscales', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 80)->unique();
            $table->string('nombre', 160);
            $table->string('driver', 80);
            $table->text('descripcion')->nullable();
            $table->string('documentacion_url', 500)->nullable();
            $table->json('capacidades')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('integraciones_fiscales', function (Blueprint $table) {
            $table->id();
            $table->integer('id_tienda')->index();
            $table->foreignId('proveedor_fiscal_id')->constrained('proveedores_fiscales');
            $table->string('nombre', 160);
            $table->string('ambiente', 20)->default('PRUEBAS');
            $table->string('url_base', 500);
            $table->string('tipo_autenticacion', 30)->default('API_KEY');
            $table->text('credenciales')->nullable();
            $table->json('configuracion')->nullable();
            $table->string('estado', 20)->default('PENDIENTE');
            $table->boolean('predeterminada')->default(false);
            $table->boolean('emision_habilitada')->default(false);
            $table->timestamp('ultima_prueba_at')->nullable();
            $table->text('ultima_respuesta')->nullable();
            $table->unsignedBigInteger('creado_por')->nullable();
            $table->unsignedBigInteger('actualizado_por')->nullable();
            $table->timestamps();
            $table->index(['id_tienda', 'estado']);
        });

        Schema::create('series_fiscales', function (Blueprint $table) {
            $table->id();
            $table->integer('id_tienda')->index();
            $table->foreignId('integracion_fiscal_id')->constrained('integraciones_fiscales')->cascadeOnDelete();
            $table->string('tipo_documento', 30)->default('FACTURA');
            $table->string('serie', 30);
            $table->unsignedBigInteger('siguiente_numero')->default(1);
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->unique(['id_tienda', 'tipo_documento', 'serie']);
        });

        Schema::create('documentos_fiscales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->integer('id_tienda')->index();
            $table->integer('id_factura')->nullable()->index();
            $table->foreignId('integracion_fiscal_id')->nullable()->constrained('integraciones_fiscales')->nullOnDelete();
            $table->foreignId('serie_fiscal_id')->nullable()->constrained('series_fiscales')->nullOnDelete();
            $table->string('tipo_documento', 30)->default('FACTURA');
            $table->string('estado', 30)->default('BORRADOR');
            $table->uuid('clave_idempotencia')->unique();
            $table->string('numero_local', 100)->nullable();
            $table->string('numero_fiscal', 150)->nullable();
            $table->string('numero_control', 150)->nullable();
            $table->string('hash_fiscal', 255)->nullable();
            $table->char('moneda', 3)->default('VES');
            $table->decimal('tasa_cambio', 18, 8)->default(1);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('impuesto', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->longText('snapshot')->nullable();
            $table->longText('solicitud')->nullable();
            $table->longText('respuesta')->nullable();
            $table->text('ultimo_error')->nullable();
            $table->timestamp('emitido_at')->nullable();
            $table->unsignedBigInteger('creado_por')->nullable();
            $table->timestamps();
            $table->index(['id_tienda', 'estado', 'created_at']);
            $table->unique(['id_tienda', 'id_factura', 'tipo_documento'], 'documento_fiscal_factura_tipo_unique');
        });

        Schema::create('eventos_fiscales', function (Blueprint $table) {
            $table->id();
            $table->uuid('documento_fiscal_id');
            $table->integer('id_tienda')->index();
            $table->string('tipo', 50);
            $table->string('estado_anterior', 30)->nullable();
            $table->string('estado_nuevo', 30)->nullable();
            $table->text('mensaje')->nullable();
            $table->json('metadatos')->nullable();
            $table->unsignedBigInteger('creado_por')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('documento_fiscal_id')->references('id')->on('documentos_fiscales')->cascadeOnDelete();
            $table->index(['documento_fiscal_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_fiscales');
        Schema::dropIfExists('documentos_fiscales');
        Schema::dropIfExists('series_fiscales');
        Schema::dropIfExists('integraciones_fiscales');
        Schema::dropIfExists('proveedores_fiscales');
    }
};
