<?php

namespace Tests\Feature;

use App\Models\PedidoWeb;
use App\Models\Metodos_PagosModel;
use App\Models\Suscripcion;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->maestros(1, 'Oliva Sport', 'oliva-sport');
        $this->maestros(2, 'Otra tienda', 'otra-tienda');

        $this->administrador = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $this->administrador->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1, 'id_tienda' => 1, 'id_usuario' => $this->administrador->id,
            'activo' => 'SI', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_public_catalog_is_scoped_to_the_store_and_web_visibility(): void
    {
        $respuesta = $this->get(route('tienda-publica.catalogo', 'oliva-sport'))
            ->assertOk()->assertSee('Oliva Sport')->assertSee('Producto tienda 1')->assertDontSee('Producto tienda 2')
            ->assertSee('Zona de entrega')->assertSee('Tarifa USD 3,50')
            ->assertDontSee('inventario físico')->assertDontSee('conectado al inventario');
        $respuesta->assertSee('Zona de entrega')->assertDontSee('Zona seleccionada');
        $this->assertSame(1, substr_count($respuesta->getContent(), 'name="id_zona_entrega"'));

        DB::table('articulos')->where('id_articulo', 1)->update(['web' => 'NO']);
        $this->get(route('tienda-publica.catalogo', 'oliva-sport'))
            ->assertOk()->assertDontSee('Producto tienda 1');
    }

    public function test_switching_main_currency_converts_catalog_and_preserves_storefront_value(): void
    {
        DB::table('tiendas')->where('id_tienda', 1)->update(['moneda_catalogo' => 'USD']);
        DB::table('tasas_bcv')->insert([
            'fecha_valor' => now('America/Caracas')->toDateString(),
            'bs_por_usd' => 400, 'verificada_en' => now(), 'fuente' => \App\Services\TasaBcv::FUENTE,
        ]);
        app(\App\Services\MonedasBase::class)->crearPara(1, (string) $this->administrador->id);
        $monedas = DB::table('monedas')->where('id_tienda', 1)->pluck('id_moneda', 'abreviatura_moneda');

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => 1, 'empresa_actual' => 1]);
        $this->get(route('articulos.index'))->assertOk()->assertSee('VES 8.000,00')->assertSee('USD 20,00');
        $this->post(route('monedas.principal', $monedas['USD']))->assertSessionHas('success');
        $this->get(route('articulos.index'))->assertOk()->assertSee('USD 20,00')->assertSee('VES 8.000,00');
        $this->post(route('monedas.principal', $monedas['VES']))->assertSessionHas('success');
        $this->assertDatabaseHas('articulos', ['id_articulo' => 1, 'precio' => 8000]);
        $this->assertDatabaseHas('tiendas', ['id_tienda' => 1, 'moneda_catalogo' => 'VES']);

        $tienda = \App\Models\TiendasModel::findOrFail(1);
        $configuracion = $tienda->configuracionWeb;
        $servicio = app(\App\Services\GestionPedidosWeb::class);
        $this->assertEquals(20, $servicio->catalogo($tienda, $configuracion)->first()->precio_web);
        $configuracion->update(['moneda' => 'VES']);
        $this->assertEquals(8000, $servicio->catalogo($tienda, $configuracion)->first()->precio_web);
        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(1))->assertRedirect();
        $this->assertDatabaseHas('pedidos_web', ['moneda' => 'VES', 'total' => 8000, 'bcv_bs_por_usd' => 400]);
    }

    public function test_storefront_uses_the_tenant_theme_without_roccocode_fallback_branding(): void
    {
        DB::table('tiendas')->where('id_tienda', 1)->update(['color_acento' => '#6B7425']);
        DB::table('tienda_web_configuraciones')->where('id_tienda', 1)->update([
            'tema' => 'BOUTIQUE',
            'color_secundario' => '#DDE4B8',
            'color_fondo' => '#F5F3EA',
            'color_texto' => '#171A12',
            'mensaje_superior' => 'Envíos a toda Venezuela',
            'cta_texto' => 'Descubrir colección',
            'titulo' => 'Muévete a tu ritmo.',
            'contenido' => json_encode([
                'catalogo_titulo' => 'Encuentra tu próximo look.',
                'pasos_titulo' => 'Tu pedido en tres pasos.',
            ]),
        ]);

        $this->get(route('tienda-publica.inicio', 'oliva-sport'))
            ->assertOk()
            ->assertSee('theme-boutique', false)
            ->assertSee('Envíos a toda Venezuela')
            ->assertSee('Muévete a tu ritmo')
            ->assertSee('Encuentra tu próximo look')
            ->assertSee('Ir al catálogo completo')
            ->assertSee('Tu pedido en tres pasos')
            ->assertSee('Lo importante, claro desde el inicio')
            ->assertSee('--store-accent: #6B7425', false)
            ->assertDontSee('roccocode-brand.png', false);
    }

    public function test_store_admin_controls_public_content_from_the_erp_without_affecting_other_stores(): void
    {
        $sesion = ['tienda_actual' => 1, 'empresa_actual' => 1];
        $respuesta = $this->actingAs($this->administrador)->withSession($sesion)
            ->put(route('tienda-web.update'), [
                'slug' => 'oliva-sport', 'id_almacen' => 1, 'tema' => 'BOUTIQUE',
                'titulo' => 'Portada administrada desde el ERP',
                'descripcion' => 'Descripción cargada por la tienda',
                'mensaje_superior' => 'Mensaje comercial editable', 'cta_texto' => 'Comprar ahora',
                'whatsapp' => '584140000000', 'instagram' => 'https://instagram.com/oliva',
                'moneda' => 'USD', 'metodos_entrega' => ['RETIRO', 'DELIVERY'],
                'reserva_minutos' => 90,
                'contenido' => [
                    'hero_kicker' => 'Colección configurada',
                    'catalogo_titulo' => 'Catálogo administrable',
                    'beneficio_1' => 'Beneficio exclusivo',
                    'paso_1_titulo' => 'Selecciona',
                    'faq_1_pregunta' => '¿Pregunta personalizada?',
                    'faq_1_respuesta' => 'Respuesta definida en el ERP.',
                    'footer_texto' => 'Pie de página personalizado',
                ],
            ]);

        $respuesta->assertRedirect();
        $this->get(route('tienda-publica.inicio', 'oliva-sport'))->assertOk()
            ->assertSee('Portada administrada desde el ERP')
            ->assertSee('Colección configurada')->assertSee('Catálogo administrable')
            ->assertSee('Beneficio exclusivo')->assertSee('¿Pregunta personalizada?')
            ->assertSee('Pie de página personalizado');
        $this->get(route('tienda-publica.inicio', 'otra-tienda'))->assertOk()
            ->assertDontSee('Colección configurada')->assertDontSee('Beneficio exclusivo');
    }

    public function test_checkout_reserves_available_stock_without_changing_physical_stock(): void
    {
        $respuesta = $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(3));
        $pedido = PedidoWeb::firstOrFail();
        $respuesta->assertRedirect(route('tienda-publica.pedido.estado', ['oliva-sport', $pedido->token_publico]));
        $this->assertSame('PENDIENTE', $pedido->estado);
        $this->assertSame('PAGO MÓVIL', $pedido->metodo_pago_nombre);
        $this->assertDatabaseHas('reservas_inventario', ['pedido_web_id' => $pedido->id, 'id_articulo' => 1, 'cantidad' => 3, 'estado' => 'ACTIVA']);
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 5]);

        $this->from(route('tienda-publica.inicio', 'oliva-sport'))
            ->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(3))
            ->assertRedirect(route('tienda-publica.inicio', 'oliva-sport'))
            ->assertSessionHasErrors('items');
        $this->assertDatabaseCount('pedidos_web', 1);
    }

    public function test_operating_lists_filter_catalog_availability_and_web_orders_by_store(): void
    {
        DB::table('articulos')->where('id_articulo', 1)->update(['referencia' => 'REF-OLIVA-01']);
        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(5))->assertRedirect();
        $pedido = PedidoWeb::firstOrFail();

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => 1, 'empresa_actual' => 1]);
        $this->get(route('articulos.index', ['buscar' => 'REF-OLIVA', 'disponibilidad' => 'sin-disponible']))
            ->assertOk()->assertSee('Producto tienda 1')->assertSee('5 reservado')->assertDontSee('Producto tienda 2');
        $this->get(route('articulos.index', ['disponibilidad' => 'disponible']))
            ->assertOk()->assertSee('No encontramos productos con esos filtros');
        $this->get(route('pedidos-web.index', ['estado' => 'PENDIENTE', 'buscar' => $pedido->codigo]))
            ->assertOk()->assertSee($pedido->codigo)->assertSee('Ver pedido');
        $this->get(route('pedidos-web.index', ['estado' => 'LISTO']))
            ->assertOk()->assertSee('No hay pedidos con esos filtros')->assertDontSee($pedido->codigo);
    }

    public function test_confirming_and_cancelling_updates_inventory_once_with_audit(): void
    {
        $banco = \App\Models\CuentaBancaria::create(['id_empresa' => 1, 'id_tienda' => 1, 'nombre' => 'Cobros web',
            'banco' => 'Banco de prueba', 'moneda' => 'USD', 'creado_por' => $this->administrador->id]);
        Metodos_PagosModel::findOrFail(1)->update(['cuenta_bancaria_id' => $banco->id]);
        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(2));
        $pedido = PedidoWeb::firstOrFail();
        $this->assertEquals(0, $banco->fresh()->saldo);
        $sesion = ['tienda_actual' => 1, 'empresa_actual' => 1];

        $this->actingAs($this->administrador)->withSession($sesion)
            ->post(route('pedidos-web.confirmar', $pedido))->assertRedirect();
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 3]);
        $this->assertDatabaseHas('movimientos_inventario', ['origen_tipo' => 'PEDIDO_WEB', 'origen_id' => $pedido->id, 'cantidad' => 2]);
        $this->assertEquals(40, $banco->fresh()->saldo);

        $this->actingAs($this->administrador)->withSession($sesion)
            ->post(route('pedidos-web.confirmar', $pedido))->assertSessionHasErrors('pedido');
        $this->assertDatabaseCount('movimientos_inventario', 1);

        $this->actingAs($this->administrador)->withSession($sesion)
            ->post(route('pedidos-web.cancelar', $pedido))->assertRedirect();
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 5]);
        $this->assertDatabaseHas('pedidos_web', ['id' => $pedido->id, 'estado' => 'CANCELADO']);
        $this->assertDatabaseCount('movimientos_inventario', 2);
        $this->assertEquals(0, $banco->fresh()->saldo);
        $this->assertDatabaseCount('movimientos_bancarios', 2);
    }

    public function test_order_status_builds_a_complete_whatsapp_message(): void
    {
        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(2));
        $pedido = PedidoWeb::firstOrFail();

        $this->get(route('tienda-publica.pedido.estado', ['oliva-sport', $pedido->token_publico]))
            ->assertOk()
            ->assertSee('Enviar pedido por WhatsApp')
            ->assertSee('Forma de pago: PAGO MÓVIL')
            ->assertSee('2 x Producto tienda 1')
            ->assertSee('pendiente de confirmación');
    }

    public function test_google_maps_location_is_saved_and_added_to_whatsapp(): void
    {
        $datos = $this->pedido(1);
        $datos['tipo_entrega'] = 'DELIVERY';
        $datos['id_zona_entrega'] = 1;
        $datos['direccion_entrega'] = 'Alta Vista, Puerto Ordaz';
        $datos['ubicacion_google_maps'] = 'https://www.google.com/maps?q=8.293600,-62.729300';

        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $datos);
        $pedido = PedidoWeb::firstOrFail();

        $this->assertSame($datos['ubicacion_google_maps'], $pedido->ubicacion_google_maps);
        $this->get(route('tienda-publica.pedido.estado', ['oliva-sport', $pedido->token_publico]))
            ->assertOk()
            ->assertSee('Ver en Google Maps')
            ->assertSee('Ubicación en Google Maps: '.$datos['ubicacion_google_maps'])
            ->assertDontSee('inventario físico')
            ->assertDontSee('La existencia está reservada');
    }

    public function test_checkout_rejects_non_google_location_links(): void
    {
        $datos = $this->pedido(1);
        $datos['ubicacion_google_maps'] = 'https://example.com/ubicacion';

        $this->from(route('tienda-publica.catalogo', 'oliva-sport'))
            ->post(route('tienda-publica.pedido.store', 'oliva-sport'), $datos)
            ->assertRedirect(route('tienda-publica.catalogo', 'oliva-sport'))
            ->assertSessionHasErrors('ubicacion_google_maps');

        $this->assertDatabaseCount('pedidos_web', 0);
    }

    public function test_checkout_rejects_payment_methods_from_another_store(): void
    {
        $datos = $this->pedido(1);
        $datos['id_metodo_pago'] = 2;

        $this->from(route('tienda-publica.catalogo', 'oliva-sport'))
            ->post(route('tienda-publica.pedido.store', 'oliva-sport'), $datos)
            ->assertRedirect(route('tienda-publica.catalogo', 'oliva-sport'))
            ->assertSessionHasErrors('id_metodo_pago');

        $this->assertDatabaseCount('pedidos_web', 0);
    }

    public function test_delivery_zone_is_server_priced_and_added_to_order_total(): void
    {
        $datos = $this->pedido(2);
        $datos['tipo_entrega'] = 'DELIVERY';
        $datos['id_zona_entrega'] = 1;
        $datos['direccion_entrega'] = 'Alta Vista, Puerto Ordaz';

        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $datos)->assertRedirect();
        $pedido = PedidoWeb::firstOrFail();

        $this->assertSame('Alta Vista', $pedido->zona_entrega_nombre);
        $this->assertSame('40.00', $pedido->subtotal);
        $this->assertSame('3.50', $pedido->costo_delivery);
        $this->assertSame('43.50', $pedido->total);
    }

    public function test_checkout_rejects_delivery_zones_from_another_store(): void
    {
        $datos = $this->pedido(1);
        $datos['tipo_entrega'] = 'DELIVERY';
        $datos['id_zona_entrega'] = 2;
        $datos['direccion_entrega'] = 'Dirección válida';

        $this->from(route('tienda-publica.catalogo', 'oliva-sport'))
            ->post(route('tienda-publica.pedido.store', 'oliva-sport'), $datos)
            ->assertSessionHasErrors('id_zona_entrega');
        $this->assertDatabaseCount('pedidos_web', 0);
    }

    public function test_required_payment_receipt_is_private_and_tenant_protected(): void
    {
        Storage::fake('local');
        DB::table('metodos_pagos')->where('id_metodo', 1)->update([
            'datos_pago' => 'Banco de prueba · 04140000000',
            'requiere_comprobante' => true,
        ]);

        $this->from(route('tienda-publica.catalogo', 'oliva-sport'))
            ->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(1))
            ->assertSessionHasErrors('comprobante');

        $datos = $this->pedido(1);
        $datos['comprobante'] = UploadedFile::fake()->image('pago.png', 640, 640);
        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $datos)->assertRedirect();
        $pedido = PedidoWeb::firstOrFail();

        $this->assertNotNull($pedido->comprobante_path);
        $this->assertSame('Banco de prueba · 04140000000', $pedido->metodo_pago_datos);
        Storage::disk('local')->assertExists($pedido->comprobante_path);

        $estado = $this->get(route('tienda-publica.pedido.estado', ['oliva-sport', $pedido->token_publico]));
        $estado->assertOk()
            ->assertSee('Comprobante de pago enviado')
            ->assertSee('Abrir comprobante')
            ->assertSee('Comprobante de pago: cargado en el pedido')
            ->assertDontSee('Comprobante de pago: http', false)
            ->assertSee('data-whatsapp-send', false)
            ->assertSee('data-return-url', false);

        $comprobanteFirmado = URL::temporarySignedRoute(
            'tienda-publica.comprobante',
            now()->addMinutes(10),
            ['token' => $pedido->token_publico]
        );
        $this->get($comprobanteFirmado)->assertOk();
        $this->get(route('tienda-publica.comprobante', $pedido->token_publico))->assertForbidden();

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => 1, 'empresa_actual' => 1])
            ->get(route('pedidos-web.comprobante', $pedido))->assertOk();
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => 1, 'empresa_actual' => 1])
            ->get(route('pedidos-web.show', $pedido))
            ->assertOk()->assertSee('Comprobante de pago')->assertSee('Abrir original');
    }

    public function test_store_admin_can_edit_delivery_prices_and_web_payment_details(): void
    {
        $sesion = ['tienda_actual' => 1, 'empresa_actual' => 1];

        $this->actingAs($this->administrador)->withSession($sesion)
            ->get(route('delivery.edit'))->assertOk()->assertSee('Alta Vista')->assertSee('Formas de entrega');

        $this->actingAs($this->administrador)->withSession($sesion)
            ->put(route('tienda-web.zonas.update', 1), [
                'nombre' => 'Alta Vista y alrededores', 'precio' => 4.25, 'orden' => 5, 'activa' => 1,
            ])->assertRedirect();
        $this->assertDatabaseHas('zonas_entrega', [
            'id' => 1, 'id_tienda' => 1, 'nombre' => 'Alta Vista y alrededores', 'precio' => 4.25,
        ]);

        $this->actingAs($this->administrador)->withSession($sesion)
            ->put(route('metodos_pagos.update', 1), [
                'nombre_metodo' => 'Pago móvil',
                'datos_configurados' => [
                    'tipo' => 'PAGO_MOVIL',
                    'banco' => 'Banco de Venezuela',
                    'titular' => 'Oliva Sport, C.A.',
                    'documento' => 'J-12345678-9',
                    'telefono' => '0414-0000000',
                    'instrucciones' => 'Indica el número de pedido en la referencia.',
                ],
                'visible_web' => 1, 'requiere_comprobante' => 1,
            ])->assertRedirect();
        $this->assertDatabaseHas('metodos_pagos', [
            'id_metodo' => 1, 'id_tienda' => 1,
            'datos_pago' => "Banco: Banco de Venezuela\nTitular: Oliva Sport, C.A.\nCédula / RIF: J-12345678-9\nTeléfono: 0414-0000000\nIndica el número de pedido en la referencia.",
            'visible_web' => true, 'requiere_comprobante' => true,
        ]);
        $this->assertSame('Banco de Venezuela', Metodos_PagosModel::findOrFail(1)->datos_configurados['banco']);
    }

    public function test_product_variants_are_selected_validated_and_saved_with_the_order(): void
    {
        DB::table('articulos')->where('id_articulo', 1)->update([
            'color' => 'Negro, Azul marino',
            'tamaño' => 'S, M, L',
        ]);

        $catalogo = $this->get(route('tienda-publica.catalogo', 'oliva-sport'));
        $catalogo->assertOk()->assertSee('Elegir opciones')->assertSee('data-variant-options', false);

        $datos = $this->pedido(2);
        $datos['items'] = json_encode([[
            'id_articulo' => 1,
            'cantidad' => 2,
            'variante_color' => 'Azul marino',
            'variante_talla' => 'M',
        ]]);
        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $datos)->assertRedirect();

        $pedido = PedidoWeb::firstOrFail();
        $this->assertDatabaseHas('pedidos_web_detalles', [
            'pedido_web_id' => $pedido->id,
            'id_articulo' => 1,
            'variante_color' => 'Azul marino',
            'variante_talla' => 'M',
        ]);
        $this->get(route('tienda-publica.pedido.estado', ['oliva-sport', $pedido->token_publico]))
            ->assertOk()->assertSee('Color: Azul marino')->assertSee('Talla: M');
    }

    public function test_spanish_and_separator_creates_independent_color_options(): void
    {
        DB::table('articulos')->where('id_articulo', 1)->update([
            'color' => 'Negro, beige y rosado',
            'tamaño' => 'S',
        ]);

        $this->get(route('tienda-publica.catalogo', 'oliva-sport'))
            ->assertOk()
            ->assertSee('3 colores');

        $datos = $this->pedido(1);
        $datos['items'] = json_encode([[
            'id_articulo' => 1,
            'cantidad' => 1,
            'variante_color' => 'rosado',
            'variante_talla' => 'S',
        ]]);

        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $datos)->assertRedirect();
        $this->assertDatabaseHas('pedidos_web_detalles', [
            'id_articulo' => 1,
            'variante_color' => 'rosado',
            'variante_talla' => 'S',
        ]);
    }

    public function test_checkout_rejects_a_variant_not_configured_for_the_product(): void
    {
        DB::table('articulos')->where('id_articulo', 1)->update(['color' => 'Negro, Azul', 'tamaño' => 'S, M']);
        $datos = $this->pedido(1);
        $datos['items'] = json_encode([[
            'id_articulo' => 1, 'cantidad' => 1,
            'variante_color' => 'Verde', 'variante_talla' => 'XL',
        ]]);

        $this->from(route('tienda-publica.catalogo', 'oliva-sport'))
            ->post(route('tienda-publica.pedido.store', 'oliva-sport'), $datos)
            ->assertSessionHasErrors('items');
        $this->assertDatabaseCount('pedidos_web', 0);
    }

    public function test_verified_custom_domain_resolves_only_its_store(): void
    {
        DB::table('dominios_tienda')->insert([
            'id_tienda' => 1, 'dominio' => 'olivasport.test', 'tipo' => 'PROPIO', 'estado' => 'VERIFICADO',
            'es_principal' => true, 'codigo_verificacion' => (string) Str::uuid(), 'verificado_en' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->withHeader('Host', 'olivasport.test')
            ->get('http://olivasport.test/')->assertOk()->assertSee('Oliva Sport')->assertSee('Ver productos')->assertDontSee('Roccocode diseña');
        $this->withHeader('Host', 'olivasport.test')
            ->get('http://olivasport.test/catalogo')->assertOk()->assertSee('Producto tienda 1')->assertDontSee('Producto tienda 2');
    }

    public function test_expired_subscription_blocks_new_public_orders(): void
    {
        DB::table('suscripciones')->where('id_tienda', 1)->update(['vence_en' => now()->subSecond()]);
        $this->from(route('tienda-publica.inicio', 'oliva-sport'))
            ->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(1))
            ->assertRedirect(route('tienda-publica.inicio', 'oliva-sport'))
            ->assertSessionHasErrors('pedido');
        $this->assertDatabaseCount('pedidos_web', 0);
    }

    public function test_expired_reservations_are_released_automatically(): void
    {
        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(4));
        $pedido = PedidoWeb::firstOrFail();
        DB::table('pedidos_web')->where('id', $pedido->id)->update(['reserva_vence_en' => now()->subMinute()]);
        DB::table('reservas_inventario')->where('pedido_web_id', $pedido->id)->update(['vence_en' => now()->subMinute()]);

        $this->artisan('pedidos-web:liberar-reservas')->assertSuccessful();

        $this->assertDatabaseHas('pedidos_web', ['id' => $pedido->id, 'estado' => 'EXPIRADO']);
        $this->assertDatabaseHas('reservas_inventario', ['pedido_web_id' => $pedido->id, 'estado' => 'VENCIDA']);
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 5]);
    }

    public function test_inventory_operations_cannot_consume_web_reservations_and_allow_unreserved_units(): void
    {
        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(4))->assertRedirect();
        $this->assertDatabaseCount('reservas_inventario', 1);
        $almacen = (array) DB::table('almacenes')->where('id_almacen', 1)->first();
        $almacen['id_almacen'] = 3;
        $almacen['nombre_almacen'] = 'Depósito secundario';
        DB::table('almacenes')->insert($almacen);

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => 1, 'empresa_actual' => 1]);
        $this->getJson(route('articulos.porAlmacen', 1))->assertOk()
            ->assertJsonPath('0.stock_actual', 5)->assertJsonPath('0.stock_reservado', 4)->assertJsonPath('0.stock_disponible', 1);
        $this->getJson(route('stockarticulos', ['id_articulo' => 1, 'id_almacen' => 1]))->assertOk()
            ->assertJsonPath('stock_disponible', 1);
        $traslado = ['id_almacen_origen' => 1, 'id_almacen_destino' => 3, 'id_articulo' => 1, 'cantidad' => 2, 'motivo' => 'Reposición'];
        $this->post(route('inventario-operaciones.trasladar'), $traslado)->assertSessionHasErrors('cantidad');
        $this->post(route('inventario-operaciones.ajustar'), ['id_almacen' => 1, 'id_articulo' => 1, 'stock_nuevo' => 3, 'motivo' => 'Conteo'])->assertSessionHasErrors('stock_nuevo');
        $this->assertDatabaseCount('operaciones_inventario', 0);
        $this->assertDatabaseCount('movimientos_inventario', 0);
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 5]);

        $traslado['cantidad'] = 1;
        $this->post(route('inventario-operaciones.trasladar'), $traslado)->assertSessionHas('success');
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 4]);
        $this->post(route('pedidos-web.confirmar', PedidoWeb::firstOrFail()))->assertSessionHas('success');
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 0]);
    }

    public function test_pos_rolls_back_when_items_are_reserved_and_can_sell_after_reservation_expires(): void
    {
        $fechaBcv = now('America/Caracas')->toDateString();
        DB::table('tasas_bcv')->insert([
            'fecha_valor' => $fechaBcv, 'bs_por_usd' => '420.50',
            'verificada_en' => now(), 'fuente' => \App\Services\TasaBcv::FUENTE,
        ]);
        DB::table('tiendas')->where('id_tienda', 1)->update(['moneda_catalogo' => 'USD']);
        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(4));
        DB::table('clientes')->insert([
            'id_cliente' => 1, 'id_tienda' => 1, 'nombre_cliente' => 'Cliente mostrador', 'correo' => 'mostrador@example.test',
            'telefono' => '1', 'direccion' => 'Caracas', 'pais' => 'VE', 'ciudad' => 'Caracas', 'activo' => 'SI',
            'fecha_nacimiento' => '2000-01-01', 'fecha_creacion' => now(), 'creado_por' => 'test',
        ]);
        DB::table('cajas')->insert(['id_caja' => 1, 'id_tienda' => 1, 'nombre_caja' => 'Principal', 'fecha_creacion' => now(), 'creado_por' => 'test']);
        DB::table('historial_cajas')->insert(['id_historial_caja' => 1, 'id_caja' => 1, 'estatus' => 'ABIERTA', 'dinero_remanente' => 0, 'fecha_creacion' => now(), 'creado_por' => $this->administrador->id]);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => 1, 'empresa_actual' => 1]);
        $venta = [
            'datos_cliente' => 1, 'datos_almacen' => 1, 'id_caja' => 1, 'id_historial_caja' => 1,
            'datos_venta' => json_encode([['id_articulo' => 1, 'precio' => 8410, 'cantidad' => 2, 'total' => 16820]]),
            'datos_totales' => json_encode([['subtotal' => 16820, 'descuento' => 0, 'impuesto' => 0, 'envio' => 0, 'total' => 16820]]),
            'datos_pagados' => json_encode(['pagado' => 16820, 'cambio' => 0]),
            'datos_pagos' => json_encode([['id_metodo' => 1, 'cantidad' => 16820]]),
        ];
        $this->post(route('punto.store'), $venta)->assertSessionHasErrors('datos_venta');
        foreach (['punto_venta', 'punto_venta_detalles', 'despachos_venta', 'movimientos_inventario', 'cuentas_cobrar'] as $tabla) {
            $this->assertDatabaseCount($tabla, 0);
        }
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 5]);
        DB::table('reservas_inventario')->update(['vence_en' => now()->subSecond()]);
        $this->post(route('punto.store'), $venta)->assertRedirect(route('punto.index'));
        $this->assertDatabaseCount('punto_venta', 1);
        $this->assertDatabaseHas('punto_venta_detalles', ['id_venta' => 1, 'precio' => 8410, 'total' => 16820]);
        $this->assertDatabaseHas('punto_venta_detalles', ['id_venta' => 1, 'costo_unitario' => 4205]);
        $this->assertDatabaseHas('punto_venta', [
            'id_venta' => 1, 'moneda_operacion' => 'VES', 'bcv_fecha_valor' => $fechaBcv, 'bcv_bs_por_usd' => '420.50',
        ]);
        DB::table('tasas_bcv')->where('fecha_valor', $fechaBcv)->update(['bs_por_usd' => '421.00']);
        $this->get(route('pedidos.show', 1))->assertOk()->assertSee('420,50000000')->assertDontSee('421,00000000');
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 3]);

        $ventaAjena = (array) DB::table('punto_venta')->first();
        DB::table('punto_venta')->insert(array_replace($ventaAjena, [
            'id_venta' => 2, 'id_tienda' => 2, 'id_almacen' => 2, 'codigo_venta' => 'VENTA-AJENA',
        ]));

        $this->get(route('facturascrearloteventas', ['pedidos' => [1, 2]]))->assertNotFound();
        $this->post(route('facturasventascrearlote'), ['datos_pedidos' => '[1,2]'])->assertNotFound();
        $this->get(route('facturascrearloteventas', ['pedidos' => [1]]))->assertOk()->assertSee('Facturar selección');
        $this->post(route('facturasventascrearlote'), ['datos_pedidos' => '[1]', 'total' => '99999'])->assertOk();
        $this->assertDatabaseHas('facturas', ['id_tienda' => 1, 'origen' => '1', 'total' => $ventaAjena['total'], 'bcv_bs_por_usd' => '420.50']);
        $this->assertDatabaseHas('punto_venta', ['id_venta' => 2, 'estatus' => $ventaAjena['estatus']]);
        $this->get(route('pedidos.index'))->assertOk()->assertSee('Ver factura')->assertSee(route('pedidos.destroy', 1));
    }

    public function test_budget_status_is_saved_and_sales_have_no_separate_invoice_tab(): void
    {
        DB::table('clientes')->insert([
            'id_cliente' => 1, 'id_tienda' => 1, 'nombre_cliente' => 'Cliente de cotización',
            'correo' => 'cotizacion@example.test', 'telefono' => '1', 'direccion' => 'Caracas', 'pais' => 'VE',
            'ciudad' => 'Caracas', 'activo' => 'SI', 'fecha_nacimiento' => '2000-01-01',
            'fecha_creacion' => now(), 'creado_por' => 'test',
        ]);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => 1, 'empresa_actual' => 1]);
        $this->get(route('presupuestos.index'))->assertOk();
        $this->post(route('presupuestos.store'), [
            'fecha_nacimiento' => today()->toDateString(), 'id_cliente' => 1, 'id_almacen' => 1, 'id_metodo' => 1, 'id_serie' => 'A',
            'datos_articulos' => json_encode([['id_articulo' => 1, 'precio_compra' => 20, 'cantidad' => 1, 'total' => 20]]),
            'datos_totales' => json_encode([['impuesto' => 0, 'descuento' => 0, 'envio' => 0, 'total' => 20]]),
        ])->assertRedirect(route('presupuestos.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('presupuestos', ['id_presupuesto' => 1, 'estatus' => 'GENERADO']);
        $this->get(route('presupuestos.index'))->assertOk()->assertSee('Cliente de cotización')->assertSee('Pendiente');
        $this->get(route('presupuestos.show', 1))->assertOk();
        $this->delete(route('presupuestos.destroy', 1))->assertRedirect(route('presupuestos.index'));
        $this->assertDatabaseHas('presupuestos', ['id_presupuesto' => 1, 'estatus' => 'ANULADO']);

        $this->get(route('pedidos.index'))->assertOk()->assertSee('Ver ventas')
            ->assertSee(route('pedidos.create'))->assertDontSee('Registro manual')
            ->assertDontSee(route('facturasventas'))->assertDontSee('Historial de ventas')->assertDontSee('Facturas de venta');
        $clienteAjeno = (array) DB::table('clientes')->where('id_cliente', 1)->first();
        DB::table('clientes')->insert(array_replace($clienteAjeno, [
            'id_cliente' => 2, 'id_tienda' => 2, 'nombre_cliente' => 'Cliente de otra tienda',
        ]));
        $this->get(route('pedidos.create'))->assertOk()->assertSee('Nueva venta')
            ->assertSee('Cliente de cotización')->assertDontSee('Cliente de otra tienda');
        $this->get(route('facturasventas'))->assertOk()->assertSee('Volver a Ventas')->assertSee(route('pedidos.index'));
    }

    public function test_servicios_se_ofrecen_y_confirman_sin_reservar_descontar_ni_reintegrar_inventario(): void
    {
        DB::table('articulos')->where('id_articulo', 1)->update(['tipo_articulo' => 'SERVICIO']);
        DB::table('stock_almacenes')->where('id_articulo', 1)->delete();
        $this->get(route('tienda-publica.catalogo', 'oliva-sport'))->assertOk()->assertSee('Producto tienda 1')->assertSee('data-service="1"', false);
        $this->post(route('tienda-publica.pedido.store', 'oliva-sport'), $this->pedido(10))->assertRedirect();
        $pedido = PedidoWeb::firstOrFail();
        $this->assertDatabaseCount('reservas_inventario', 0);
        $gestion = app(\App\Services\GestionPedidosWeb::class);
        $gestion->confirmar($pedido, $this->administrador);
        $this->assertDatabaseHas('pedidos_web_detalles', ['pedido_web_id' => $pedido->id, 'tipo_articulo' => 'SERVICIO']);
        $gestion->cancelar($pedido, $this->administrador);
        $this->assertDatabaseMissing('stock_almacenes', ['id_articulo' => 1]);
        $this->assertDatabaseCount('movimientos_inventario', 0);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => 1, 'empresa_actual' => 1]);
        $this->get(route('articulos.edit', 1))->assertOk()->assertSee('value="SERVICIO" selected', false);
        $this->post(route('inventario-operaciones.ajustar'), ['id_almacen' => 1, 'id_articulo' => 1, 'stock_nuevo' => 3, 'motivo' => 'No aplicable'])->assertUnprocessable();
    }

    public function test_punto_de_venta_cobra_servicios_y_su_anulacion_no_crea_existencias(): void
    {
        DB::table('articulos')->where('id_articulo', 1)->update(['tipo_articulo' => 'SERVICIO']);
        DB::table('stock_almacenes')->where('id_articulo', 1)->delete();
        DB::table('tiendas')->where('id_tienda', 1)->update(['moneda_catalogo' => 'VES']);
        DB::table('clientes')->insert(['id_cliente' => 1, 'id_tienda' => 1, 'nombre_cliente' => 'Cliente mostrador',
            'correo' => 'cliente@test.test', 'telefono' => '1', 'direccion' => 'Caracas', 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => 'test']);
        DB::table('cajas')->insert(['id_caja' => 1, 'id_tienda' => 1, 'nombre_caja' => 'Principal', 'fecha_creacion' => now(), 'creado_por' => 'test']);
        DB::table('historial_cajas')->insert(['id_historial_caja' => 1, 'id_caja' => 1, 'estatus' => 'ABIERTA', 'dinero_remanente' => 0, 'fecha_creacion' => now(), 'creado_por' => $this->administrador->id]);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => 1, 'empresa_actual' => 1]);
        $productos = \App\Models\ArticulosModel::ArticulosAlmacen(1);
        $this->assertEquals('SERVICIO', $productos->firstWhere('id_articulo', 1)->tipo_articulo);
        $venta = ['datos_cliente' => 1, 'datos_almacen' => 1, 'id_caja' => 1, 'id_historial_caja' => 1,
            'datos_venta' => json_encode([['id_articulo' => 1, 'precio' => 20, 'cantidad' => 2, 'total' => 40]]),
            'datos_totales' => json_encode([['subtotal' => 40, 'descuento' => 0, 'impuesto' => 0, 'envio' => 0, 'total' => 40]]),
            'datos_pagados' => json_encode(['pagado' => 40, 'cambio' => 0]),
            'datos_pagos' => json_encode([['id_metodo' => 1, 'cantidad' => 40]])];
        $this->post(route('punto.store'), $venta)->assertRedirect(route('punto.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('punto_venta_detalles', ['id_venta' => 1, 'tipo_articulo' => 'SERVICIO', 'costo_unitario' => 10]);
        $this->assertDatabaseCount('despachos_venta', 0);
        $this->assertDatabaseCount('movimientos_inventario', 0);
        $this->delete(route('pedidos.destroy', 1))->assertRedirect();
        $this->assertDatabaseHas('punto_venta', ['id_venta' => 1, 'estatus' => 'ANULADO']);
        $this->assertDatabaseMissing('stock_almacenes', ['id_articulo' => 1]);
    }

    private function pedido(float $cantidad): array
    {
        return [
            'cliente_nombre' => 'Cliente Web', 'cliente_documento' => 'V-12345678',
            'cliente_telefono' => '04141234567', 'cliente_correo' => 'cliente@example.test',
            'tipo_entrega' => 'RETIRO', 'id_zona_entrega' => null, 'direccion_entrega' => null, 'ubicacion_google_maps' => null, 'notas' => null,
            'id_metodo_pago' => 1,
            'items' => json_encode([['id_articulo' => 1, 'cantidad' => $cantidad]]),
        ];
    }

    private function maestros(int $id, string $nombre, string $slug): void
    {
        $tiempos = ['created_at' => now(), 'updated_at' => now()];
        DB::table('empresas')->insert(array_merge($tiempos, [
            'id_empresa' => $id, 'nombre' => $nombre, 'razon_social' => $nombre.', C.A.', 'direccion' => 'Caracas',
            'codigo_postal' => '1010', 'poblacion' => 'Caracas', 'provincia' => 'Distrito Capital',
            'nif' => 'J-0000000'.$id.'-0', 'telefono' => '04140000000', 'fecha_creacion' => now(), 'creado_por' => 'test',
        ]));
        DB::table('tiendas')->insert(array_merge($tiempos, [
            'id_tienda' => $id, 'id_empresa' => $id, 'nombre' => $nombre, 'slug' => $slug,
            'direccion' => 'Caracas', 'codigo_postal' => '1010', 'poblacion' => 'Caracas', 'provincia' => 'Distrito Capital',
            'telefono' => '584140000000', 'estado_plataforma' => 'ACTIVA', 'fecha_creacion' => now(), 'creado_por' => 'test',
        ]));
        DB::table('suscripciones')->insert(array_merge($tiempos, [
            'id_tienda' => $id, 'estado' => Suscripcion::ACTIVA, 'inicia_en' => now()->subDay(),
            'vence_en' => now()->addMonth(), 'migrada' => true,
        ]));
        DB::table('almacenes')->insert(array_merge($tiempos, [
            'id_almacen' => $id, 'id_tienda' => $id, 'nombre_almacen' => 'Almacén '.$id, 'direccion' => 'Caracas',
            'codigo_postal' => '1010', 'poblacion' => 'Caracas', 'provincia' => 'Distrito Capital', 'telefono' => '000',
            'fecha_creacion' => now(), 'creado_por' => 'test',
        ]));
        DB::table('categorias')->insert(array_merge($tiempos, [
            'id_categoria' => $id, 'id_tienda' => $id, 'nombre_categoria' => 'Categoría '.$id,
            'fecha_creacion' => now(), 'creado_por' => 'test',
        ]));
        DB::table('unidades')->insert(array_merge($tiempos, [
            'id_unidad' => $id, 'id_tienda' => $id, 'nombre_unidad' => 'Unidad', 'abreviatura_unidad' => 'Ud.',
            'fecha_creacion' => now(), 'creado_por' => 'test',
        ]));
        DB::table('articulos')->insert(array_merge($tiempos, [
            'id_articulo' => $id, 'id_tienda' => $id, 'nombre_articulo' => 'Producto tienda '.$id,
            'descripcion_articulo' => 'Descripción', 'precio' => 20, 'precio_compra' => 10,
            'id_unidad' => $id, 'id_categoria' => $id, 'estatus' => 'ACTIVO', 'activo' => 'SI', 'web' => 'SI',
            'fecha_creacion' => now(), 'creado_por' => 'test',
        ]));
        DB::table('stock_almacenes')->insert(array_merge($tiempos, [
            'id_almacen' => $id, 'id_articulo' => $id, 'stock_actual' => 5,
            'fecha_creacion' => now(), 'creado_por' => 'test',
        ]));
        DB::table('metodos_pagos')->insert(array_merge($tiempos, [
            'id_metodo' => $id, 'id_tienda' => $id, 'nombre_metodo' => 'PAGO MÓVIL', 'activo' => 'SI',
            'datos_pago' => 'Datos de pago tienda '.$id, 'requiere_comprobante' => false, 'visible_web' => true,
            'fecha_creacion' => now(), 'creado_por' => 'test',
        ]));
        DB::table('zonas_entrega')->insert(array_merge($tiempos, [
            'id' => $id, 'id_tienda' => $id, 'nombre' => $id === 1 ? 'Alta Vista' : 'Otra zona',
            'precio' => $id === 1 ? 3.50 : 9.99, 'activa' => true, 'orden' => 10,
        ]));
        DB::table('tienda_web_configuraciones')->insert(array_merge($tiempos, [
            'id_tienda' => $id, 'id_almacen' => $id, 'activa' => true, 'titulo' => 'Compra en '.$nombre,
            'descripcion' => 'Catálogo público', 'whatsapp' => '584140000000', 'moneda' => 'USD',
            'metodos_entrega' => 'RETIRO,DELIVERY', 'reserva_minutos' => 120,
        ]));
    }
}
