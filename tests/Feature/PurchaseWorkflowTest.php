<?php

namespace Tests\Feature;

use App\Actions\Inventario\ConfirmarRecepcionCompra;
use App\Models\OrdenCompra;
use App\Models\RecepcionCompra;
use App\Models\SolicitudCompra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class PurchaseWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_middleware_rejects_a_store_not_assigned_to_the_user(): void
    {
        $this->crearDatosMaestros();
        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1,
            'id_tienda' => 1,
            'id_usuario' => $usuario->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($usuario)
            ->withSession(['tienda_actual' => 999])
            ->get(route('inicio'))
            ->assertOk()
            ->assertSessionHas('tienda_actual', '1')
            ->assertSessionHas('empresa_actual', 1);
    }

    public function test_direct_purchase_creates_and_confirms_its_receipt_automatically(): void
    {
        $this->crearDatosMaestros();
        $fechaBcv = now('America/Caracas')->toDateString();
        DB::table('tasas_bcv')->insert([
            'fecha_valor' => $fechaBcv, 'bs_por_usd' => '400.25',
            'verificada_en' => now(), 'fuente' => \App\Services\TasaBcv::FUENTE,
        ]);
        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1,
            'id_tienda' => 1,
            'id_usuario' => $usuario->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($usuario)
            ->withSession(['tienda_actual' => 1])
            ->get(route('compras.nueva'))
            ->assertRedirect(route('ordenes-compra.create'));
        $this->get(route('ordenes-compra.create', ['modalidad' => 'ORDEN']))
            ->assertOk()
            ->assertSee('Nueva compra directa')
            ->assertSee('name="tipo_compra" value="DIRECTA"', false)
            ->assertDontSee('Solicitudes y comparativos');

        $respuesta = $this->actingAs($usuario)
            ->withSession(['tienda_actual' => 1])
            ->post(route('ordenes-compra.store'), [
                'id_proveedor' => 1,
                'id_almacen' => 1,
                'tipo_compra' => 'DIRECTA',
                'moneda' => 'VES',
                'descuento' => 0,
                'envio' => 0,
                'detalles' => [[
                    'id_articulo' => 1,
                    'cantidad' => 3,
                    'precio_unitario' => 10,
                    'porcentaje_impuesto' => 0,
                ]],
            ]);

        $orden = OrdenCompra::query()->firstOrFail();
        $respuesta->assertRedirect(route('ordenes-compra.show', $orden));
        $this->assertDatabaseHas('ordenes_compra', [
            'id_orden_compra' => $orden->id_orden_compra,
            'estado' => 'RECIBIDA',
            'moneda_operacion' => 'VES',
            'bcv_bs_por_usd' => '400.25',
            'bcv_fecha_valor' => $fechaBcv,
        ]);
        $this->assertDatabaseHas('recepciones_compra', [
            'id_orden_compra' => $orden->id_orden_compra,
            'estado' => 'CONFIRMADA',
        ]);
        $this->assertDatabaseHas('stock_almacenes', [
            'id_almacen' => 1,
            'id_articulo' => 1,
            'stock_actual' => 3,
        ]);
        $this->assertDatabaseCount('movimientos_inventario', 1);

        $recepcion = $orden->recepciones()->firstOrFail();
        $this->get(route('ordenes-compra.index'))->assertOk()
            ->assertSee(route('compras.nueva'))
            ->assertSee(route('ordenes-compra.show', $orden).'#entrada-inventario')
            ->assertDontSee(route('recepciones-compra.index'));
        $this->get(route('ordenes-compra.show', $orden))->assertOk()
            ->assertSee('400,25000000')
            ->assertSee('Entrada de inventario')->assertSee(route('recepciones-compra.show', $recepcion));
        $this->get(route('recepciones-compra.show', $recepcion))->assertOk()
            ->assertSee(route('ordenes-compra.show', $orden).'#entrada-inventario');

        DB::table('facturas')->insert([
            'id_factura' => 99, 'origen' => '0', 'id_tienda' => 1, 'tipo' => 'COMP',
            'id_cliente' => 1, 'id_almacen' => 1, 'codigo_factura' => 'COMP-99',
            'fecha_creacion' => now(), 'creado_por' => $usuario->id,
            'total' => 30, 'impuesto' => 0, 'descuento' => 0, 'envio' => 0,
        ]);
        $this->get(route('ordenes-compra.index'))->assertOk()
            ->assertSee('COMP-99')->assertSee(route('verfacturacompra', 99));
        $this->get(route('verfacturacompra', 99))->assertOk()->assertSee('COMP-99');

        $datosOrden = [
            'id_proveedor' => 1, 'id_almacen' => 1, 'tipo_compra' => 'ORDEN', 'moneda' => 'VES',
            'detalles' => [['id_articulo' => 1, 'cantidad' => 2, 'precio_unitario' => 10]],
        ];
        $this->post(route('ordenes-compra.store'), $datosOrden)->assertSessionHasErrors('tipo_compra');
        $this->get(route('configuracion-operativa.edit'))->assertOk()
            ->assertSee('Compra directa')->assertSee('Solicitud y orden')->assertDontSee('value="ORDEN"', false);
        $this->from(route('configuracion-operativa.edit'))->put(route('configuracion-operativa.update'), [
            'modo_compras' => 'ORDEN', 'modo_ventas' => 'POS',
        ])->assertSessionHasErrors('modo_compras');
        $this->put(route('configuracion-operativa.update'), [
            'modo_compras' => 'COMPLETA', 'modo_ventas' => 'POS',
        ])->assertSessionHasNoErrors();
        $this->get(route('compras.nueva'))->assertRedirect(route('solicitudes-compra.create'));
        $this->get(route('ordenes-compra.create'))->assertRedirect(route('solicitudes-compra.create'));
        $this->post(route('ordenes-compra.store'), [...$datosOrden, 'tipo_compra' => 'DIRECTA'])
            ->assertSessionHasErrors('tipo_compra');
        $this->assertDatabaseCount('ordenes_compra', 1);
        $this->assertDatabaseCount('movimientos_inventario', 1);
    }

    public function test_partial_receipts_update_inventory_once_and_complete_the_order(): void
    {
        $this->crearDatosMaestros();
        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);

        $orden = OrdenCompra::query()->create([
            'id_empresa' => 1,
            'id_tienda' => 1,
            'id_almacen' => 1,
            'id_proveedor' => 1,
            'codigo' => 'OC-TEST-000001',
            'tipo_compra' => 'ORDEN',
            'estado' => 'EMITIDA',
            'moneda' => 'EUR',
            'subtotal' => 100,
            'total' => 100,
            'fecha_emision' => now(),
            'creado_por' => $usuario->id,
        ]);
        $detalleOrden = $orden->detalles()->create([
            'id_articulo' => 1,
            'descripcion' => 'Artículo de prueba',
            'cantidad' => 10,
            'precio_unitario' => 10,
            'subtotal' => 100,
            'total' => 100,
        ]);

        $primera = $this->crearRecepcion($orden, $detalleOrden->id_orden_compra_detalle, 4.5, 'REC-TEST-000001', $usuario);
        $accion = app(ConfirmarRecepcionCompra::class);
        $accion->ejecutar($primera, $usuario->id);

        $this->assertDatabaseHas('stock_almacenes', [
            'id_almacen' => 1,
            'id_articulo' => 1,
            'stock_actual' => 4.5,
        ]);
        $this->assertDatabaseHas('ordenes_compra', [
            'id_orden_compra' => $orden->id_orden_compra,
            'estado' => 'PARCIALMENTE_RECIBIDA',
        ]);
        $this->assertDatabaseCount('movimientos_inventario', 1);

        try {
            $accion->ejecutar($primera, $usuario->id);
            $this->fail('La misma recepción no debe poder confirmarse dos veces.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('movimientos_inventario', 1);
        }

        $segunda = $this->crearRecepcion($orden, $detalleOrden->id_orden_compra_detalle, 5.5, 'REC-TEST-000002', $usuario);
        $accion->ejecutar($segunda, $usuario->id);

        $this->assertDatabaseHas('stock_almacenes', [
            'id_almacen' => 1,
            'id_articulo' => 1,
            'stock_actual' => 10,
        ]);
        $this->assertDatabaseHas('ordenes_compra', [
            'id_orden_compra' => $orden->id_orden_compra,
            'estado' => 'RECIBIDA',
        ]);
        $this->assertDatabaseCount('movimientos_inventario', 2);
    }

    public function test_purchase_request_market_analysis_creates_an_order_without_delivery_notes(): void
    {
        $this->crearDatosMaestros();
        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1, 'id_tienda' => 1, 'id_usuario' => $usuario->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($usuario)->withSession(['tienda_actual' => 1]);
        $this->put(route('configuracion-operativa.update'), [
            'modo_compras' => 'COMPLETA', 'modo_ventas' => 'POS',
        ])->assertSessionHasNoErrors();
        $this->get(route('compras.nueva'))->assertRedirect(route('solicitudes-compra.create'));
        $this->get(route('solicitudes-compra.create'))->assertOk()->assertSee('Nueva solicitud de compra');
        $this->post(route('solicitudes-compra.store'), [
                'id_almacen' => 1,
                'motivo' => 'Reponer inventario',
                'detalles' => [['id_articulo' => 1, 'cantidad' => 5]],
            ])->assertRedirect();

        $solicitud = SolicitudCompra::query()->with('detalles')->firstOrFail();
        $detalle = $solicitud->detalles->first();

        $this->actingAs($usuario)->withSession(['tienda_actual' => 1])
            ->post(route('solicitudes-compra.ofertas.store', $solicitud), [
                'id_proveedor' => 1,
                'moneda' => 'VES',
                'precios' => [$detalle->id => 20],
                'impuestos' => [$detalle->id => 16],
            ])->assertRedirect();

        $respuesta = $this->actingAs($usuario)->withSession(['tienda_actual' => 1])
            ->post(route('solicitudes-compra.generar-orden', $solicitud), ['id_proveedor' => 1]);

        $orden = OrdenCompra::query()->firstOrFail();
        $respuesta->assertRedirect(route('ordenes-compra.show', $orden));
        $this->assertSame($solicitud->id, $orden->solicitud_compra_id);
        $this->assertDatabaseHas('ordenes_compra', ['estado' => 'EMITIDA', 'total' => 116]);
        $this->assertDatabaseCount('movimientos_inventario', 0);
        $this->get(route('solicitudes-compra.show', $solicitud))->assertOk()
            ->assertSee('Abrir orden y recepción')->assertDontSee('Guardar en comparación');
        $this->from(route('solicitudes-compra.show', $solicitud))
            ->post(route('solicitudes-compra.generar-orden', $solicitud), ['id_proveedor' => 1])
            ->assertSessionHasErrors('solicitud');
        $this->assertDatabaseCount('ordenes_compra', 1);

        $this->post(route('recepciones-compra.store', $orden), [
            'detalles' => [[
                'id_orden_compra_detalle' => $orden->detalles()->firstOrFail()->id_orden_compra_detalle,
                'cantidad' => 5,
            ]],
        ])->assertRedirect();
        $this->assertDatabaseCount('movimientos_inventario', 0);
        $recepcion = $orden->recepciones()->firstOrFail();
        $this->post(route('recepciones-compra.confirmar', $recepcion))->assertRedirect();
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 5]);
        $this->assertDatabaseCount('albaranes', 0);
        $this->assertDatabaseCount('albaranes_ventas', 0);
    }

    public function test_held_sale_does_not_touch_inventory_or_create_a_dispatch(): void
    {
        $this->crearDatosMaestros();
        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1, 'id_tienda' => 1, 'id_usuario' => $usuario->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('clientes')->insert([
            'id_cliente' => 1, 'id_tienda' => 1, 'nombre_cliente' => 'Cliente de prueba',
            'correo' => 'cliente@example.test', 'telefono' => '000', 'direccion' => 'Dirección',
            'pais' => 'Venezuela', 'ciudad' => 'Caracas', 'activo' => 'SI',
            'fecha_nacimiento' => '2000-01-01',
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('stock_almacenes')->insert([
            'id_articulo' => 1, 'id_almacen' => 1, 'stock_actual' => 8,
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($usuario)->withSession(['tienda_actual' => 1])
            ->postJson(route('ventas-espera.store'), [
                'nombre' => 'Cliente vuelve en 10 minutos',
                'id_cliente' => 1,
                'id_almacen' => 1,
                'articulos' => [['id_articulo' => 1, 'cantidad' => 2, 'precio' => 15]],
                'totales' => ['total' => 30],
            ])->assertCreated()->assertJsonPath('ok', true);

        $this->assertDatabaseHas('ventas_en_espera', ['estado' => 'PENDIENTE']);
        $this->assertDatabaseHas('stock_almacenes', ['id_articulo' => 1, 'stock_actual' => 8]);
        $this->assertDatabaseCount('punto_venta', 0);
        $this->assertDatabaseCount('despachos_venta', 0);
    }

    public function test_inventory_adjustment_and_transfer_are_auditable(): void
    {
        $this->crearDatosMaestros();
        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1, 'id_tienda' => 1, 'id_usuario' => $usuario->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('almacenes')->insert([
            'id_almacen' => 2, 'id_tienda' => 1, 'nombre_almacen' => 'Sucursal',
            'direccion' => 'Dirección', 'codigo_postal' => '00000', 'poblacion' => 'Ciudad',
            'provincia' => 'Provincia', 'telefono' => '000', 'fecha_creacion' => now(),
            'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('stock_almacenes')->insert([
            'id_articulo' => 1, 'id_almacen' => 1, 'stock_actual' => 10,
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($usuario)->withSession(['tienda_actual' => 1])
            ->post(route('inventario-operaciones.ajustar'), [
                'id_almacen' => 1, 'id_articulo' => 1, 'stock_nuevo' => 12, 'motivo' => 'Conteo físico',
            ])->assertRedirect();
        $this->actingAs($usuario)->withSession(['tienda_actual' => 1])
            ->post(route('inventario-operaciones.trasladar'), [
                'id_almacen_origen' => 1, 'id_almacen_destino' => 2,
                'id_articulo' => 1, 'cantidad' => 4, 'motivo' => 'Reposición de sucursal',
            ])->assertRedirect();

        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 8]);
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 2, 'id_articulo' => 1, 'stock_actual' => 4]);
        $this->assertDatabaseCount('operaciones_inventario', 2);
        $this->assertDatabaseCount('movimientos_inventario', 3);
    }

    public function test_paid_point_of_sale_creates_a_direct_inventory_dispatch(): void
    {
        $this->crearDatosMaestros();
        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1, 'id_tienda' => 1, 'id_usuario' => $usuario->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('clientes')->insert([
            'id_cliente' => 1, 'id_tienda' => 1, 'nombre_cliente' => 'Cliente de prueba',
            'correo' => 'cliente@example.test', 'telefono' => '000', 'direccion' => 'Dirección',
            'pais' => 'Venezuela', 'ciudad' => 'Caracas', 'activo' => 'SI', 'fecha_nacimiento' => '2000-01-01',
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('cajas')->insert([
            'id_caja' => 1, 'nombre_caja' => 'Caja principal', 'id_tienda' => 1,
            'fecha_creacion' => now(), 'creado_por' => $usuario->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('historial_cajas')->insert([
            'id_historial_caja' => 1, 'id_caja' => 1, 'estatus' => 'ABIERTA', 'dinero_remanente' => 0,
            'fecha_creacion' => now(), 'creado_por' => $usuario->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('metodos_pagos')->insert([
            'id_metodo' => 1, 'id_tienda' => 1, 'nombre_metodo' => 'Efectivo', 'activo' => 'SI',
            'fecha_creacion' => now(), 'creado_por' => $usuario->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('stock_almacenes')->insert([
            'id_articulo' => 1, 'id_almacen' => 1, 'stock_actual' => 8,
            'fecha_creacion' => now(), 'creado_por' => $usuario->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $respuesta = $this->actingAs($usuario)->withSession(['tienda_actual' => 1])
            ->post(route('punto.store'), [
                'datos_cliente' => 1,
                'datos_almacen' => 1,
                'id_caja' => 1,
                'id_historial_caja' => 1,
                'datos_venta' => json_encode([['id_articulo' => 1, 'precio' => 15, 'cantidad' => 2, 'total' => 30]]),
                'datos_totales' => json_encode([['subtotal' => 30, 'descuento' => 0, 'impuesto' => 0, 'envio' => 0, 'total' => 30]]),
                'datos_pagados' => json_encode(['pagado' => 30, 'cambio' => 0]),
                'datos_pagos' => json_encode([['id_metodo' => 1, 'cantidad' => 30]]),
            ]);

        $respuesta->assertRedirect(route('punto.index'));
        $this->assertDatabaseHas('punto_venta', ['id_tienda' => 1, 'total' => 30, 'estado_pago' => 'PAGADO']);
        $this->assertDatabaseHas('despachos_venta', ['id_tienda' => 1, 'estado' => 'PROCESADO']);
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 6]);
        $this->assertDatabaseHas('movimientos_inventario', ['tipo' => 'DESPACHO_VENTA', 'cantidad' => 2]);
        $this->assertDatabaseCount('albaranes_ventas', 0);

        $despacho = DB::table('despachos_venta')->first();
        $urlVenta = route('pedidos.show', $despacho->id_venta);
        $this->get(route('despachos-venta.index'))->assertRedirect(route('pedidos.index'));
        $this->get(route('pedidos.index'))->assertOk()->assertSee($urlVenta.'#salida-inventario');
        $detalle = $this->get($urlVenta)->assertOk()->assertSee('Salida de inventario')->assertSee($despacho->codigo);
        $this->assertSame(1, substr_count($detalle->getContent(), 'id="salida-inventario"'));
        $this->assertSame(1, substr_count($detalle->getContent(), $despacho->codigo));
    }

    public function test_credit_point_of_sale_dispatches_stock_and_creates_receivable_for_the_balance(): void
    {
        $this->crearDatosMaestros();
        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1, 'id_tienda' => 1, 'id_usuario' => $usuario->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('clientes')->insert([
            'id_cliente' => 1, 'id_tienda' => 1, 'nombre_cliente' => 'Cliente a crédito',
            'correo' => 'credito@example.test', 'telefono' => '000', 'direccion' => 'Dirección',
            'pais' => 'Venezuela', 'ciudad' => 'Caracas', 'activo' => 'SI', 'fecha_nacimiento' => '2000-01-01',
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('cajas')->insert([
            'id_caja' => 1, 'nombre_caja' => 'Caja principal', 'id_tienda' => 1,
            'fecha_creacion' => now(), 'creado_por' => $usuario->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('historial_cajas')->insert([
            'id_historial_caja' => 1, 'id_caja' => 1, 'estatus' => 'ABIERTA', 'dinero_remanente' => 0,
            'fecha_creacion' => now(), 'creado_por' => $usuario->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('metodos_pagos')->insert([
            'id_metodo' => 1, 'id_tienda' => 1, 'nombre_metodo' => 'Pago móvil', 'activo' => 'SI',
            'fecha_creacion' => now(), 'creado_por' => $usuario->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('stock_almacenes')->insert([
            'id_articulo' => 1, 'id_almacen' => 1, 'stock_actual' => 8,
            'fecha_creacion' => now(), 'creado_por' => $usuario->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $respuesta = $this->actingAs($usuario)->withSession(['tienda_actual' => 1, 'empresa_actual' => 1])
            ->post(route('punto.store'), [
                'datos_cliente' => 1, 'datos_almacen' => 1, 'id_caja' => 1, 'id_historial_caja' => 1,
                'datos_venta' => json_encode([['id_articulo' => 1, 'precio' => 15, 'cantidad' => 2, 'total' => 30]]),
                'datos_totales' => json_encode([['subtotal' => 30, 'descuento' => 0, 'impuesto' => 0, 'envio' => 0, 'total' => 30]]),
                'datos_pagados' => json_encode(['pagado' => 10, 'por_pagar' => 20, 'cambio' => 0]),
                'datos_pagos' => json_encode([['id_metodo' => 1, 'cantidad' => 10]]),
                'venta_credito' => 1, 'dias_credito' => 15,
            ]);

        $respuesta->assertRedirect(route('punto.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('punto_venta', ['id_tienda' => 1, 'total' => 30, 'total_pagado' => 10, 'por_pagar' => 20, 'estado_pago' => 'PARCIAL']);
        $this->assertDatabaseHas('cuentas_cobrar', ['id_tienda' => 1, 'id_cliente' => 1, 'origen_tipo' => 'VENTA', 'origen_id' => 1, 'monto_original' => 30, 'saldo' => 20]);
        $this->assertDatabaseHas('stock_almacenes', ['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 6]);
        $this->assertDatabaseHas('despachos_venta', ['id_tienda' => 1, 'estado' => 'PROCESADO']);
    }

    public function test_cash_session_can_be_opened_and_closed_for_the_active_store(): void
    {
        $this->crearDatosMaestros();
        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1, 'id_tienda' => 1, 'id_usuario' => $usuario->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('cajas')->insert([
            'id_caja' => 1, 'nombre_caja' => 'Caja principal', 'id_tienda' => 1,
            'fecha_creacion' => now(), 'creado_por' => $usuario->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $apertura = $this->actingAs($usuario)->withSession(['tienda_actual' => 1])
            ->postJson(route('cajas.abrir'), ['id_caja' => 1]);
        $apertura->assertCreated()->assertJsonPath('ok', true);
        $historialId = $apertura->json('id_historial_caja');
        $this->assertDatabaseHas('historial_cajas', [
            'id_historial_caja' => $historialId,
            'dinero_remanente' => 0,
        ]);

        $this->actingAs($usuario)->withSession(['tienda_actual' => 1])
            ->postJson(route('cajas.cerrar'), [
                'id_historial_caja' => $historialId,
                'efectivo_teorico' => 0,
                'efectivo_recuento' => 0,
                'efectivo_remanente' => 0,
                'efectivo_retirado' => 0,
                'total_tarjeta' => 0,
                'total_contado' => 0,
                'total_efectivo' => 0,
                'total_otros' => 0,
                'total_ventas' => 0,
            ])->assertOk()->assertJsonPath('ok', true);

        $this->assertDatabaseHas('historial_cajas', ['id_historial_caja' => $historialId, 'estatus' => 'CERRADA']);
    }

    public function test_compra_de_servicio_se_registra_sin_ingreso_fisico_de_inventario(): void
    {
        $this->crearDatosMaestros();
        DB::table('articulos')->where('id_articulo', 1)->update(['tipo_articulo' => 'SERVICIO']);
        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert(['id_usuario_tienda' => 1, 'id_usuario' => $usuario->id, 'id_tienda' => 1, 'activo' => 'SI']);
        $this->actingAs($usuario)->withSession(['empresa_actual' => 1, 'tienda_actual' => 1]);
        app(\App\Services\MonedasBase::class)->crearPara(1, (string) $usuario->id);
        $this->post(route('ordenes-compra.store'), ['id_proveedor' => 1, 'id_almacen' => 1, 'tipo_compra' => 'DIRECTA',
            'moneda' => 'VES', 'descuento' => 0, 'envio' => 0,
            'detalles' => [['id_articulo' => 1, 'cantidad' => 3, 'precio_unitario' => 10, 'porcentaje_impuesto' => 0]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('ordenes_compra', ['id_orden_compra' => 1, 'estado' => 'RECIBIDA', 'total' => 30]);
        $this->assertDatabaseHas('ordenes_compra_detalles', ['id_articulo' => 1, 'cantidad_recibida' => 3]);
        $this->assertDatabaseMissing('stock_almacenes', ['id_articulo' => 1]);
        $this->assertDatabaseCount('movimientos_inventario', 0);
    }

    private function crearRecepcion(
        OrdenCompra $orden,
        int $idDetalleOrden,
        float $cantidad,
        string $codigo,
        User $usuario
    ): RecepcionCompra {
        $recepcion = RecepcionCompra::query()->create([
            'id_orden_compra' => $orden->id_orden_compra,
            'id_empresa' => 1,
            'id_tienda' => 1,
            'id_almacen' => 1,
            'id_proveedor' => 1,
            'codigo' => $codigo,
            'estado' => 'BORRADOR',
            'creado_por' => $usuario->id,
        ]);
        $recepcion->detalles()->create([
            'id_orden_compra_detalle' => $idDetalleOrden,
            'id_articulo' => 1,
            'cantidad' => $cantidad,
        ]);

        return $recepcion;
    }

    private function crearDatosMaestros(): void
    {
        $marcasTiempo = ['created_at' => now(), 'updated_at' => now()];
        Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);

        DB::table('empresas')->insert(array_merge($marcasTiempo, [
            'id_empresa' => 1,
            'nombre' => 'Empresa de prueba',
            'razon_social' => 'Empresa de prueba, S.L.',
            'direccion' => 'Dirección',
            'codigo_postal' => '00000',
            'poblacion' => 'Ciudad',
            'provincia' => 'Provincia',
            'nif' => 'TEST-1',
            'telefono' => '000',
            'fecha_creacion' => now(),
            'creado_por' => 'test',
        ]));
        DB::table('tiendas')->insert(array_merge($marcasTiempo, [
            'id_tienda' => 1,
            'id_empresa' => 1,
            'nombre' => 'Tienda de prueba',
            'direccion' => 'Dirección',
            'codigo_postal' => '00000',
            'poblacion' => 'Ciudad',
            'provincia' => 'Provincia',
            'telefono' => '000',
            'fecha_creacion' => now(),
            'creado_por' => 'test',
        ]));
        DB::table('suscripciones')->insert(array_merge($marcasTiempo, [
            'id_tienda' => 1,
            'estado' => 'ACTIVA',
            'inicia_en' => now()->subDay(),
            'vence_en' => now()->addYear(),
            'migrada' => true,
        ]));
        DB::table('almacenes')->insert(array_merge($marcasTiempo, [
            'id_almacen' => 1,
            'id_tienda' => 1,
            'nombre_almacen' => 'Almacén principal',
            'direccion' => 'Dirección',
            'codigo_postal' => '00000',
            'poblacion' => 'Ciudad',
            'provincia' => 'Provincia',
            'telefono' => '000',
            'fecha_creacion' => now(),
            'creado_por' => 'test',
        ]));
        DB::table('categorias')->insert(array_merge($marcasTiempo, [
            'id_categoria' => 1,
            'id_tienda' => 1,
            'nombre_categoria' => 'General',
            'fecha_creacion' => now(),
            'creado_por' => 'test',
        ]));
        DB::table('unidades')->insert(array_merge($marcasTiempo, [
            'id_unidad' => 1,
            'id_tienda' => 1,
            'nombre_unidad' => 'Unidad',
            'abreviatura_unidad' => 'Ud.',
            'fecha_creacion' => now(),
            'creado_por' => 'test',
        ]));
        DB::table('articulos')->insert(array_merge($marcasTiempo, [
            'id_articulo' => 1,
            'nombre_articulo' => 'Artículo de prueba',
            'descripcion_articulo' => 'Artículo de prueba',
            'precio' => 15,
            'precio_compra' => 10,
            'id_unidad' => 1,
            'id_categoria' => 1,
            'id_tienda' => 1,
            'estatus' => 'ACTIVO',
            'activo' => 'SI',
            'fecha_creacion' => now(),
            'creado_por' => 'test',
        ]));
        DB::table('proveedores')->insert(array_merge($marcasTiempo, [
            'id_proveedor' => 1,
            'id_tienda' => 1,
            'nombre_proveedor' => 'Proveedor de prueba',
            'correo' => 'proveedor@example.test',
            'telefono' => '000',
            'direccion' => 'Dirección',
            'pais' => 'País',
            'ciudad' => 'Ciudad',
            'activo' => 'SI',
            'fecha_creacion' => now(),
            'creado_por' => 'test',
        ]));
        DB::table('monedas')->insert(array_merge($marcasTiempo, [
            'id_moneda' => 1,
            'id_tienda' => 1,
            'nombre_moneda' => 'Bolívar',
            'abreviatura_moneda' => 'VES',
            'simbolo_moneda' => 'Bs.',
            'tasa_cambio' => 1,
            'es_principal' => true,
            'decimales' => 2,
            'activo' => 'SI',
            'fecha_creacion' => now(),
            'creado_por' => 'test',
        ]));
    }
}
