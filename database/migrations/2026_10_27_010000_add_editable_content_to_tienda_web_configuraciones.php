<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tienda_web_configuraciones', function (Blueprint $table) {
            $table->string('portada_imagen', 500)->nullable()->after('color_texto');
            $table->json('contenido')->nullable()->after('cta_texto');
        });

        $oliva = DB::table('tiendas')->where('slug', 'oliva-sport')->first();
        if ($oliva) {
            DB::table('tienda_web_configuraciones')->where('id_tienda', $oliva->id_tienda)->update([
                'portada_imagen' => 'assets/images/tenants/oliva-sport/campaign-hero.png',
                'contenido' => json_encode([
                    'hero_kicker' => 'NUEVA EXPERIENCIA · OLIVA SPORT',
                    'beneficio_1' => 'Colección disponible en línea',
                    'beneficio_2' => 'Pedidos rápidos, sin registro',
                    'beneficio_3' => 'Envíos a toda Venezuela',
                    'catalogo_kicker' => 'OLIVA SPORT / SHOP',
                    'catalogo_titulo' => 'Encuentra tu look.',
                    'catalogo_descripcion' => 'Explora las piezas disponibles, filtra por categoría y arma tu pedido en pocos minutos.',
                    'catalogo_seccion' => 'Lo nuevo en la tienda',
                    'manifiesto_kicker' => 'OLIVA SPORT / PUERTO ORDAZ',
                    'manifiesto_titulo' => 'Activewear que acompaña tu fuerza, dentro y fuera del entrenamiento.',
                    'manifiesto_descripcion' => 'Explora la colección y arma tu pedido de forma rápida y sencilla.',
                    'pasos_titulo' => 'Tu pedido en tres pasos.',
                    'pasos_descripcion' => 'Sin registros innecesarios. Elige tus piezas y envía la solicitud directamente a la tienda.',
                    'contacto_titulo' => 'Estamos para atenderte',
                    'footer_texto' => 'Compra en línea con atención directa.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('tienda_web_configuraciones', function (Blueprint $table) {
            $table->dropColumn(['portada_imagen', 'contenido']);
        });
    }
};
