<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tiendas', function (Blueprint $table) {
            $table->string('slug', 120)->nullable()->after('nombre')->unique();
        });

        $usados = [];
        DB::table('tiendas')->orderBy('id_tienda')->get()->each(function ($tienda) use (&$usados) {
            $base = Str::slug($tienda->nombre) ?: 'tienda-'.$tienda->id_tienda;
            $slug = $base;
            $sufijo = 2;
            while (isset($usados[$slug]) || DB::table('tiendas')->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$sufijo++;
            }
            $usados[$slug] = true;
            DB::table('tiendas')->where('id_tienda', $tienda->id_tienda)->update(['slug' => $slug]);
        });

        Schema::create('tienda_web_configuraciones', function (Blueprint $table) {
            $table->id();
            $table->integer('id_tienda')->unique();
            $table->integer('id_almacen')->nullable();
            $table->boolean('activa')->default(true);
            $table->string('titulo', 160)->nullable();
            $table->text('descripcion')->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('instagram', 160)->nullable();
            $table->string('moneda', 10)->default('USD');
            $table->string('metodos_entrega', 250)->nullable();
            $table->text('instrucciones_pago')->nullable();
            $table->unsignedSmallInteger('reserva_minutos')->default(120);
            $table->timestamps();

            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas')->cascadeOnDelete();
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes')->nullOnDelete();
        });

        Schema::create('dominios_tienda', function (Blueprint $table) {
            $table->id();
            $table->integer('id_tienda');
            $table->string('dominio', 253)->unique();
            $table->string('tipo', 20)->default('PROPIO');
            $table->string('estado', 20)->default('PENDIENTE')->index();
            $table->boolean('es_principal')->default(false);
            $table->uuid('codigo_verificacion')->unique();
            $table->dateTime('verificado_en')->nullable();
            $table->timestamps();

            $table->index(['id_tienda', 'estado']);
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas')->cascadeOnDelete();
        });

        Schema::create('pedidos_web', function (Blueprint $table) {
            $table->id();
            $table->integer('id_empresa');
            $table->integer('id_tienda');
            $table->integer('id_almacen');
            $table->string('codigo', 50);
            $table->uuid('token_publico')->unique();
            $table->string('estado', 30)->default('PENDIENTE')->index();
            $table->string('cliente_nombre', 160);
            $table->string('cliente_documento', 30)->nullable();
            $table->string('cliente_telefono', 30);
            $table->string('cliente_correo', 160)->nullable();
            $table->text('direccion_entrega')->nullable();
            $table->string('tipo_entrega', 30)->default('RETIRO');
            $table->text('notas')->nullable();
            $table->string('moneda', 10)->default('USD');
            $table->decimal('subtotal', 18, 2);
            $table->decimal('total', 18, 2);
            $table->dateTime('reserva_vence_en');
            $table->dateTime('confirmado_en')->nullable();
            $table->dateTime('cancelado_en')->nullable();
            $table->foreignId('gestionado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['id_tienda', 'codigo']);
            $table->index(['id_tienda', 'estado', 'created_at']);
            $table->foreign('id_empresa')->references('id_empresa')->on('empresas');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
        });

        Schema::create('pedidos_web_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_web_id')->constrained('pedidos_web')->cascadeOnDelete();
            $table->integer('id_articulo');
            $table->string('nombre', 250);
            $table->decimal('precio_unitario', 18, 2);
            $table->decimal('cantidad', 18, 4);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();

            $table->unique(['pedido_web_id', 'id_articulo']);
            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
        });

        Schema::create('reservas_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_web_id')->constrained('pedidos_web')->cascadeOnDelete();
            $table->integer('id_tienda');
            $table->integer('id_almacen');
            $table->integer('id_articulo');
            $table->decimal('cantidad', 18, 4);
            $table->string('estado', 20)->default('ACTIVA')->index();
            $table->dateTime('vence_en')->index();
            $table->dateTime('aplicada_en')->nullable();
            $table->timestamps();

            $table->unique(['pedido_web_id', 'id_articulo']);
            $table->index(['id_tienda', 'id_almacen', 'id_articulo', 'estado'], 'reservas_disponibilidad_idx');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
            $table->foreign('id_almacen')->references('id_almacen')->on('almacenes');
            $table->foreign('id_articulo')->references('id_articulo')->on('articulos');
        });

        DB::table('tiendas')->orderBy('id_tienda')->get()->each(function ($tienda) {
            $almacen = DB::table('almacenes')->where('id_tienda', $tienda->id_tienda)->orderBy('id_almacen')->value('id_almacen');
            DB::table('tienda_web_configuraciones')->insert([
                'id_tienda' => $tienda->id_tienda,
                'id_almacen' => $almacen,
                'activa' => true,
                'titulo' => 'Compra fácil, recibe a tu manera',
                'descripcion' => 'Explora nuestro catálogo y arma tu pedido en pocos pasos.',
                'whatsapp' => $tienda->telefono,
                'moneda' => 'USD',
                'metodos_entrega' => 'RETIRO,DELIVERY',
                'reserva_minutos' => 120,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas_inventario');
        Schema::dropIfExists('pedidos_web_detalles');
        Schema::dropIfExists('pedidos_web');
        Schema::dropIfExists('dominios_tienda');
        Schema::dropIfExists('tienda_web_configuraciones');
        Schema::table('tiendas', fn (Blueprint $table) => $table->dropColumn('slug'));
    }
};
