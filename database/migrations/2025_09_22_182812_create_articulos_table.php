<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('articulos', function (Blueprint $table) {
           


            $table->integer('id_articulo')->primary();
            $table->string('nombre_articulo', 250);
            $table->string('descripcion_articulo', 250);
            $table->float('precio');
            $table->float('precio_compra');
            $table->integer('id_unidad');
            $table->integer('id_categoria');
            $table->integer('id_tienda');
            $table->string('imagen_articulo', 300)->nullable();
            $table->string('estatus', 250);
            $table->string('activo', 2);
            $table->dateTime('fecha_creacion');
            $table->string('creado_por', 100);
            $table->timestamps();

            $table->foreign('id_unidad')->references('id_unidad')->on('unidades');
            $table->foreign('id_categoria')->references('id_categoria')->on('categorias');
            $table->foreign('id_tienda')->references('id_tienda')->on('tiendas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articulos');
    }
};
