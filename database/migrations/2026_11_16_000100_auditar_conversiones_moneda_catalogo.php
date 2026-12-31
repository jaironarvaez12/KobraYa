<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('cambios_moneda_catalogo', function(Blueprint $t) {
            $t->id(); $t->integer('id_empresa'); $t->integer('id_tienda')->index();
            $t->string('moneda_anterior',10); $t->string('moneda_nueva',10);
            $t->decimal('factor',28,16); $t->decimal('bcv_bs_por_usd',20,8)->nullable();
            $t->date('bcv_fecha_valor')->nullable(); $t->unsignedBigInteger('realizado_por')->nullable();
            $t->unsignedInteger('productos')->default(0); $t->timestamps();
        });
        Schema::create('cambios_moneda_catalogo_precios', function(Blueprint $t) {
            $t->id(); $t->foreignId('cambio_id')->constrained('cambios_moneda_catalogo');
            $t->integer('id_articulo'); $t->json('precios_anteriores'); $t->json('precios_nuevos');
            $t->unique(['cambio_id','id_articulo']);
        });
    }
    public function down(): void { throw new LogicException('Los respaldos de cambios de moneda no se eliminan automáticamente.'); }
};
