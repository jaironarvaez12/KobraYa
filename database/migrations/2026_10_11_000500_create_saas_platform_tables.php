<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('es_superadministrador')->default(false)->after('activo')->index();
        });

        Schema::table('tiendas', function (Blueprint $table) {
            $table->string('imagen_oscura', 300)->nullable()->after('imagen');
            $table->string('favicon', 300)->nullable()->after('imagen_oscura');
            $table->string('color_acento', 7)->nullable()->after('favicon');
            $table->string('estado_plataforma', 20)->default('ACTIVA')->after('color_acento')->index();
        });

        Schema::create('planes_suscripcion', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->decimal('precio', 14, 2)->default(0);
            $table->string('moneda', 10)->default('USD');
            $table->unsignedInteger('duracion_dias')->nullable();
            $table->text('descripcion')->nullable();
            $table->json('caracteristicas')->nullable();
            $table->boolean('activo')->default(true)->index();
            $table->boolean('es_legacy')->default(false);
            $table->timestamps();
        });

        Schema::create('suscripciones', function (Blueprint $table) {
            $table->id();
            $table->integer('id_tienda')->unique();
            $table->foreignId('plan_id')->nullable()->constrained('planes_suscripcion')->nullOnDelete();
            $table->string('estado', 20)->index();
            $table->string('estado_anterior', 20)->nullable();
            $table->dateTime('inicia_en');
            $table->dateTime('vence_en')->nullable()->index();
            $table->dateTime('prueba_vence_en')->nullable();
            $table->dateTime('ultima_renovacion_en')->nullable();
            $table->dateTime('proxima_renovacion_en')->nullable();
            $table->boolean('migrada')->default(false);
            $table->foreignId('gestionada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas')->cascadeOnDelete();
        });

        Schema::create('pagos_suscripciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('suscripcion_id')->constrained('suscripciones')->cascadeOnDelete();
            $table->uuid('clave_idempotencia')->unique();
            $table->decimal('monto', 14, 2);
            $table->string('moneda', 10);
            $table->unsignedInteger('periodo_dias');
            $table->dateTime('pagado_en');
            $table->string('referencia', 150)->nullable();
            $table->text('notas')->nullable();
            $table->foreignId('registrado_por')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('eventos_suscripcion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('suscripcion_id')->constrained('suscripciones')->cascadeOnDelete();
            $table->integer('id_tienda')->index();
            $table->string('tipo', 50)->index();
            $table->string('estado_anterior', 20)->nullable();
            $table->string('estado_nuevo', 20)->nullable();
            $table->json('datos_anteriores')->nullable();
            $table->json('datos_nuevos')->nullable();
            $table->foreignId('realizado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas')->cascadeOnDelete();
        });

        $ahora = now()->utc();
        $planContinuidad = DB::table('planes_suscripcion')->insertGetId([
            'nombre' => 'Continuidad para tiendas existentes',
            'precio' => 0,
            'moneda' => 'USD',
            'duracion_dias' => null,
            'descripcion' => 'Licencia de transición creada automáticamente para no interrumpir tiendas existentes.',
            'activo' => false,
            'es_legacy' => true,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        DB::table('tiendas')->orderBy('id_tienda')->chunkById(200, function ($tiendas) use ($planContinuidad, $ahora) {
            $registros = [];
            foreach ($tiendas as $tienda) {
                $registros[] = [
                    'id_tienda' => $tienda->id_tienda,
                    'plan_id' => $planContinuidad,
                    'estado' => 'ACTIVA',
                    'inicia_en' => $ahora,
                    'vence_en' => null,
                    'migrada' => true,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
            }
            if ($registros !== []) {
                DB::table('suscripciones')->insert($registros);
            }
        }, 'id_tienda');
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_suscripcion');
        Schema::dropIfExists('pagos_suscripciones');
        Schema::dropIfExists('suscripciones');
        Schema::dropIfExists('planes_suscripcion');

        Schema::table('tiendas', function (Blueprint $table) {
            $table->dropColumn(['imagen_oscura', 'favicon', 'color_acento', 'estado_plataforma']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('es_superadministrador');
        });
    }
};
