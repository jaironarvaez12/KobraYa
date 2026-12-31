<?php
namespace Tests\Feature;

use App\Models\{ArticulosModel, ConfiguracionOperativa, Metodos_PagosModel, RestauranteMesa, User, VentaEnEspera};
use App\Services\CrearEmpresaInicial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RestauranteTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\SimulaIdsManualesMysql;
    private User $admin;
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() === 'sqlite') DB::getPdo()->sqliteCreateFunction('CONCAT', fn (...$partes) => implode('', $partes));
        $this->admin = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        $this->crearEmpresa($this->admin);
        $this->admin = $this->admin->fresh();
        $this->actingAs($this->admin)->withSession(['empresa_actual' => 1, 'tienda_actual' => 1]);
        ConfiguracionOperativa::where('id_empresa', 1)->update(['modo_ventas' => 'RESTAURANTE']);
        DB::table('tiendas')->where('id_tienda', 1)->update(['moneda_catalogo' => 'VES']);
        DB::table('clientes')->insert(['id_cliente' => 1, 'id_tienda' => 1, 'nombre_cliente' => 'Mostrador', 'direccion' => 'Caracas', 'telefono' => '04141234567', 'correo' => 'cliente@example.test', 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        DB::table('categorias')->insert(['id_categoria' => 1, 'id_tienda' => 1, 'nombre_categoria' => 'Comida', 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        DB::table('unidades')->insert(['id_unidad' => 1, 'id_tienda' => 1, 'nombre_unidad' => 'Unidad', 'abreviatura_unidad' => 'und', 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        ArticulosModel::create(['id_articulo' => 1, 'id_tienda' => 1, 'nombre_articulo' => 'Almuerzo', 'descripcion_articulo' => 'Menú', 'tipo_articulo' => 'PRODUCTO', 'id_categoria' => 1, 'id_unidad' => 1, 'precio' => 100, 'precio_compra' => 50, 'tipo_iva' => 1, 'activo' => 'SI', 'estatus' => 'ACTIVO', 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        DB::table('stock_almacenes')->insert(['id_almacen' => 1, 'id_articulo' => 1, 'stock_actual' => 10, 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        Metodos_PagosModel::create(['id_metodo' => 1, 'id_tienda' => 1, 'nombre_metodo' => 'Efectivo', 'activo' => 'SI', 'datos_configurados' => ['tipo' => 'EFECTIVO'], 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
    }
    private function crearEmpresa(User $user)
    {
        return app(CrearEmpresaInicial::class)->ejecutar($user, ['nombre_empresa' => 'Restaurante '.$user->id, 'razon_social' => 'Restaurante', 'rif' => 'J-12345678-'.$user->id, 'direccion' => 'Caracas', 'ciudad' => 'Caracas', 'estado' => 'DC', 'telefono' => '04141234567']);
    }
    private function mesa(): RestauranteMesa
    {
        return RestauranteMesa::create(['id_tienda' => 1, 'nombre' => 'Mesa 1', 'zona' => 'Terraza', 'capacidad' => 4]);
    }
    private function abrir(RestauranteMesa $mesa): VentaEnEspera
    {
        $this->post(route('restaurante.abrir', $mesa), ['id_cliente' => 1, 'id_almacen' => 1, 'comensales' => 2])->assertSessionHasNoErrors()->assertRedirect();
        return VentaEnEspera::findOrFail($mesa->fresh()->cuenta_abierta_id);
    }
    private function consumo(int $version = 1, int $cantidad = 2): array
    {
        return ['version' => $version, 'id_cliente' => 1, 'id_almacen' => 1, 'comensales' => 2, 'nota_mesa' => 'Sin picante', 'articulos' => [['id_articulo' => 1, 'cantidad' => $cantidad, 'precio' => 0.01]], 'totales' => ['impuesto_pct' => 0, 'descuento_tipo' => 'fijo', 'descuento' => 0, 'envio' => 0, 'total' => 0.02]];
    }
    private function cobro(VentaEnEspera $cuenta, int $cantidad = 2): array
    {
        return ['datos_cliente' => 1, 'datos_almacen' => 1, 'id_caja' => 1, 'id_historial_caja' => 1, 'datos_venta' => json_encode([['id_articulo' => 1, 'cantidad' => $cantidad]]), 'datos_totales' => json_encode([['total' => $cantidad * 100, 'descuento' => 0, 'impuesto' => 0, 'envio' => 0]]), 'datos_pagados' => '{}', 'datos_pagos' => json_encode([['id_metodo' => 1, 'cantidad' => $cantidad * 100]]), 'venta_espera_id' => $cuenta->id, 'mesa_version' => $cuenta->version];
    }
    public function test_admin_configura_mesas_y_pantalla_tiene_zonas_y_cuentas(): void
    {
        $this->post(route('restaurante.mesas.store'), ['nombre' => 'Mesa 1', 'zona' => 'Salón', 'capacidad' => 4])->assertSessionHasNoErrors();
        $this->post(route('restaurante.mesas.store'), ['nombre' => 'Mesa 1', 'zona' => 'Otra', 'capacidad' => 4])->assertSessionHasErrors('nombre');
        $this->get(route('restaurante.index'))->assertOk()->assertSee('Mesas disponibles')->assertSee('Mesa 1');
        $this->get(route('configuracion-operativa.edit'))->assertOk()->assertSee('Restaurante y mesas');
    }
    public function test_abrir_guardar_y_recuperar_no_descuenta_inventario_ni_requiere_caja(): void
    {
        $cuenta = $this->abrir($this->mesa());
        $this->putJson(route('restaurante.update', $cuenta), $this->consumo())->assertOk()->assertJsonPath('version', 2);
        $this->assertEquals(200, $cuenta->fresh()->totales['total']);
        $this->assertEquals(100, $cuenta->fresh()->articulos[0]['precio']);
        $this->assertDatabaseHas('stock_almacenes', ['id_articulo' => 1, 'stock_actual' => 10]);
        $this->assertDatabaseCount('punto_venta', 0); $this->assertDatabaseCount('historial_cajas', 0);
        $this->get(route('punto.index', ['cuenta_mesa' => $cuenta->id]))->assertOk()->assertSee('Guardar mesa')->assertSee('Sin picante');
        $this->get(route('restaurante.index'))->assertOk()->assertSee('Ocupada');
    }
    public function test_cobrar_libera_mesa_y_descuenta_una_sola_vez(): void
    {
        $mesa = $this->mesa(); $cuenta = $this->abrir($mesa);
        $this->putJson(route('restaurante.update', $cuenta), $this->consumo())->assertOk();
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated(); $datos = $this->cobro($cuenta->fresh());
        $this->post(route('punto.store'), $datos)->assertSessionHasNoErrors()->assertRedirect(route('punto.index'));
        $this->assertNull($mesa->fresh()->cuenta_abierta_id);
        $this->assertDatabaseHas('ventas_en_espera', ['id' => $cuenta->id, 'estado' => 'COMPLETADA', 'venta_mesa_id' => 1]);
        $this->postJson(route('punto.store'), $datos)->assertStatus(422); $this->assertDatabaseCount('punto_venta', 1);
        $this->assertDatabaseHas('stock_almacenes', ['id_articulo' => 1, 'stock_actual' => 8]);
        $this->postJson(route('cajas.cerrar'), ['id_historial_caja' => 1, 'efectivo_recuento' => 200])->assertOk();
        $this->assertNotEquals($cuenta->id, $this->abrir($mesa)->id);
    }

    public function test_mesa_abierta_hace_una_semana_impide_cerrar_hasta_anularla(): void
    {
        $cuenta = $this->abrir($this->mesa());
        $cuenta->forceFill(['created_at' => now()->subWeek()])->save();
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        $this->getJson(route('cajas.totales', 1))->assertOk()
            ->assertJsonPath('pendientes_cierre.total', 1)->assertJsonPath('pendientes_cierre.mesas', 1)
            ->assertJsonPath('pendientes_cierre.detalle.0.nombre', 'Mesa 1');
        $this->postJson(route('cajas.cerrar'), ['id_historial_caja' => 1, 'efectivo_recuento' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('cuentas_abiertas');
        $this->assertDatabaseHas('historial_cajas', ['id_historial_caja' => 1, 'estatus' => 'ABIERTA', 'cerrada_en' => null]);
        $this->assertDatabaseHas('ventas_en_espera', ['id' => $cuenta->id, 'estado' => 'PENDIENTE']);
        $this->assertDatabaseCount('punto_venta', 0);
        $this->post(route('restaurante.cancelar', $cuenta), ['version' => 1])->assertSessionHasNoErrors();
        $this->postJson(route('cajas.cerrar'), ['id_historial_caja' => 1, 'efectivo_recuento' => 0])->assertOk();
    }

    public function test_turno_antiguo_permite_cobrar_la_mesa_pendiente_antes_del_cierre(): void
    {
        $cuenta = $this->abrir($this->mesa());
        $this->putJson(route('restaurante.update', $cuenta), $this->consumo())->assertOk();
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        DB::table('historial_cajas')->where('id_historial_caja', 1)->update(['fecha_creacion' => now()->subWeek()]);
        $this->postJson(route('cajas.cerrar'), ['id_historial_caja' => 1, 'efectivo_recuento' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('cuentas_abiertas');
        $this->get(route('punto.index', ['cuenta_mesa' => $cuenta->id]))->assertOk()
            ->assertViewHas('historialAbierto', fn ($historial) => $historial?->id_historial_caja === 1);
        $this->post(route('punto.store'), $this->cobro($cuenta->fresh()))->assertSessionHasNoErrors();
        $this->postJson(route('cajas.cerrar'), ['id_historial_caja' => 1, 'efectivo_recuento' => 200])->assertOk();
        $this->assertDatabaseCount('historial_cajas', 1);
        $this->assertDatabaseHas('historial_cajas', ['id_historial_caja' => 1, 'estatus' => 'CERRADA']);
        $this->assertDatabaseHas('punto_venta', ['id_historial_caja' => 1, 'total' => 200]);
    }
    public function test_ocupacion_y_version_antigua_no_sobrescriben(): void
    {
        $mesa = $this->mesa(); $cuenta = $this->abrir($mesa);
        $this->postJson(route('restaurante.abrir', $mesa), ['id_cliente' => 1, 'id_almacen' => 1, 'comensales' => 2])->assertUnprocessable();
        $this->putJson(route('restaurante.update', $cuenta), $this->consumo())->assertOk();
        $this->putJson(route('restaurante.update', $cuenta), $this->consumo(1, 5))->assertUnprocessable();
        $this->assertEquals(2, $cuenta->fresh()->articulos[0]['cantidad']); $this->assertDatabaseCount('ventas_en_espera', 1);
    }

    public function test_cobro_bancario_completo_con_id_manual_no_falla_y_actualiza_saldo_una_vez(): void
    {
        $this->conIdsManualesMysql(function () {
            $banco = \App\Models\CuentaBancaria::create(['id_empresa' => 1, 'id_tienda' => 1, 'nombre' => 'Cobros',
                'banco' => 'Banco de prueba', 'moneda' => 'VES', 'creado_por' => $this->admin->id]);
            Metodos_PagosModel::findOrFail(1)->update(['nombre_metodo' => 'Pago móvil', 'cuenta_bancaria_id' => $banco->id]);
            $cuenta = $this->abrir($this->mesa());
            $this->putJson(route('restaurante.update', $cuenta), $this->consumo())->assertOk();
            $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
            $datos = $this->cobro($cuenta->fresh());
            $this->post(route('punto.store'), $datos)->assertSessionHasNoErrors()->assertRedirect(route('punto.index'));
            $this->get(route('punto.index'))->assertOk()->assertSee('Comprobante de venta');
            $this->assertEquals(200, $banco->fresh()->saldo);
            $this->assertDatabaseHas('movimientos_bancarios', ['origen_tipo' => 'VENTA_PAGO', 'origen_id' => 1, 'monto' => 200]);
            $this->postJson(route('punto.store'), $datos)->assertUnprocessable();
            $this->assertDatabaseCount('movimientos_bancarios', 1);
            $this->assertDatabaseHas('stock_almacenes', ['id_articulo' => 1, 'stock_actual' => 8]);
        });
    }
    public function test_cobro_sin_guardar_o_desde_pestana_antigua_no_hace_movimientos(): void
    {
        $cuenta = $this->abrir($this->mesa()); $this->putJson(route('restaurante.update', $cuenta), $this->consumo())->assertOk();
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        $this->postJson(route('punto.store'), $this->cobro($cuenta->fresh(), 3))->assertUnprocessable();
        $this->postJson(route('punto.store'), $this->cobro($cuenta))->assertUnprocessable();
        $this->assertDatabaseCount('punto_venta', 0); $this->assertDatabaseHas('stock_almacenes', ['id_articulo' => 1, 'stock_actual' => 10]);
    }

    public function test_historial_abre_ticket_y_factura_unificados_y_enlaces_en_otra_pestana(): void
    {
        $cuenta = $this->abrir($this->mesa());
        $this->putJson(route('restaurante.update', $cuenta), $this->consumo())->assertOk();
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        $this->post(route('punto.store'), $this->cobro($cuenta->fresh()))->assertSessionHasNoErrors();
        $this->get(route('facturapedidoventa', 1))->assertOk()->assertViewIs('PuntoVenta.Ticket')
            ->assertSee('COMPROBANTE DE VENTA')->assertSee('data-ticket-subtotal>200,00', false)
            ->assertSee('58 mm')->assertDontSee('tm_invoice');
        $this->get(route('verfacturaventalistado', 1))->assertNotFound();
        // Un ID de factura distinto de la venta no debe confundirse con otro recurso.
        DB::table('facturas')->insert(['id_factura' => 6, 'id_tienda' => 1, 'codigo_factura' => 'ANTERIOR',
            'origen' => '0', 'tipo' => 'VENT', 'total' => 0, 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        $this->get(route('crearfactura', 1))->assertOk()->assertViewIs('PuntoVenta.Ticket')
            ->assertSee('FACTURA DE VENTA')->assertSee('data-ticket-total>200,00', false)->assertDontSee('tm_invoice');
        $this->get(route('verfacturaventalistado', 1))->assertOk()->assertViewIs('PuntoVenta.Ticket');
        $this->get(route('verfacturaventa', 7))->assertOk()->assertViewIs('PuntoVenta.Ticket');
        $this->get(route('pedidos.index'))->assertOk()->assertSee('rocco-sale-actions')
            ->assertSee('href="'.route('facturapedidoventa', 1).'" target="_blank" rel="noopener"', false)
            ->assertSee('href="'.route('verfacturaventalistado', 1).'" target="_blank" rel="noopener"', false);
        $otro = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']); $tienda = $this->crearEmpresa($otro);
        $this->actingAs($otro->fresh())->withSession(['empresa_actual' => $tienda->id_empresa, 'tienda_actual' => $tienda->id_tienda]);
        $this->get(route('facturapedidoventa', 1))->assertNotFound();
        $this->get(route('verfacturaventalistado', 1))->assertNotFound();
        $this->get(route('verfacturaventa', 7))->assertNotFound();
    }
    public function test_anular_libera_sin_borrar_historial_y_ruta_generica_no_puede_anularla(): void
    {
        $mesa = $this->mesa(); $cuenta = $this->abrir($mesa);
        $this->deleteJson(route('ventas-espera.destroy', $cuenta))->assertUnprocessable();
        $this->post(route('restaurante.cancelar', $cuenta), ['version' => 1])->assertSessionHasNoErrors();
        $this->assertNull($mesa->fresh()->cuenta_abierta_id);
        $this->assertDatabaseHas('ventas_en_espera', ['id' => $cuenta->id, 'estado' => 'CANCELADA']);
        $this->assertDatabaseHas('stock_almacenes', ['id_articulo' => 1, 'stock_actual' => 10]);
    }
    public function test_no_cambia_modalidad_con_cuentas_abiertas(): void
    {
        $this->abrir($this->mesa());
        $this->put(route('configuracion-operativa.update'), ['modo_compras' => 'DIRECTA', 'modo_ventas' => 'POS'])->assertSessionHasErrors('modo_ventas');
    }
    public function test_lectura_no_permite_abrir_ni_configurar(): void
    {
        $mesa = $this->mesa(); $this->admin->syncRoles([]);
        $this->admin->forceFill(['permisos_operativos' => ['ventas' => ['ver']]])->save(); $this->actingAs($this->admin->fresh());
        $this->get(route('restaurante.index'))->assertOk();
        $this->postJson(route('restaurante.abrir', $mesa), ['id_cliente' => 1, 'id_almacen' => 1, 'comensales' => 2])->assertForbidden();
        $this->postJson(route('restaurante.mesas.store'), ['nombre' => 'Mesa 2', 'zona' => 'Salón', 'capacidad' => 4])->assertForbidden();
    }
    public function test_otra_empresa_no_accede_a_mesa_cuenta_ni_consumo(): void
    {
        $mesa = $this->mesa(); $cuenta = $this->abrir($mesa);
        $otro = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']); $tienda = $this->crearEmpresa($otro);
        $this->actingAs($otro->fresh())->withSession(['empresa_actual' => $tienda->id_empresa, 'tienda_actual' => $tienda->id_tienda]);
        $this->postJson(route('restaurante.abrir', $mesa), ['id_cliente' => 1, 'id_almacen' => 1, 'comensales' => 2])->assertNotFound();
        $this->putJson(route('restaurante.update', $cuenta), $this->consumo())->assertNotFound();
        $this->get(route('punto.index', ['cuenta_mesa' => $cuenta->id]))->assertNotFound();
    }
    public function test_descuento_porcentual_e_iva_se_recalculan(): void
    {
        $cuenta = $this->abrir($this->mesa()); $datos = $this->consumo();
        $datos['totales'] = ['descuento_tipo' => 'porcentaje', 'descuento' => 10, 'impuesto_pct' => 16, 'envio' => 0];
        $this->putJson(route('restaurante.update', $cuenta), $datos)->assertOk();
        $this->assertEquals(208.8, $cuenta->fresh()->totales['total']);
    }

    public function test_admin_activa_desde_mesas_sin_cambiar_compras_ni_crear_ventas(): void
    {
        ConfiguracionOperativa::where('id_empresa', 1)->update(['modo_ventas' => 'POS', 'modo_compras' => 'COMPLETA']);
        $mesa = $this->mesa();
        $this->get(route('restaurante.index'))->assertForbidden();
        $this->put(route('restaurante.activar'))->assertRedirect(route('restaurante.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('configuraciones_operativas', ['id_empresa' => 1, 'modo_ventas' => 'RESTAURANTE', 'modo_compras' => 'COMPLETA']);
        $this->get(route('restaurante.index'))->assertOk()->assertDontSee('Activa la atención por mesas');
        $this->abrir($mesa);
        $this->assertDatabaseCount('punto_venta', 0);
    }

    public function test_empleado_no_puede_activar_modalidad_con_url_directa(): void
    {
        ConfiguracionOperativa::where('id_empresa', 1)->update(['modo_ventas' => 'POS']);
        $this->admin->syncRoles([]);
        $this->admin->forceFill(['permisos_operativos' => ['ventas' => ['ver', 'crear', 'editar']]])->save();
        $this->actingAs($this->admin->fresh());
        $this->putJson(route('restaurante.activar'))->assertForbidden();
        $this->assertDatabaseHas('configuraciones_operativas', ['id_empresa' => 1, 'modo_ventas' => 'POS']);
    }

    public function test_abre_mesa_sin_clientes_y_nombre_no_crea_registro(): void
    {
        DB::table('clientes')->delete(); $mesa = $this->mesa();
        $this->get(route('restaurante.index'))->assertOk()->assertDontSee('Crea un cliente de mostrador');
        $this->post(route('restaurante.abrir', $mesa), ['cliente_modo' => 'OCASIONAL', 'cliente_nombre' => 'María', 'id_almacen' => 1, 'comensales' => 2])->assertSessionHasNoErrors()->assertRedirect();
        $cuenta = VentaEnEspera::findOrFail($mesa->fresh()->cuenta_abierta_id);
        $this->assertNull($cuenta->id_cliente);
        $this->assertEquals('María', $cuenta->cliente_ocasional);
        $this->assertDatabaseCount('clientes', 0);
        $this->get(route('punto.index', ['cuenta_mesa' => $cuenta->id]))->assertOk()->assertSee('María · Sin registrar');
        $datos = $this->consumo(); $datos['id_cliente'] = 0;
        $this->putJson(route('restaurante.update', $cuenta), $datos)->assertOk();
        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseHas('stock_almacenes', ['id_articulo' => 1, 'stock_actual' => 10]);
    }

    public function test_crear_cliente_en_mesa_solo_requiere_nombre_y_no_duplica_al_reenviar(): void
    {
        $mesa = $this->mesa(); $datos = ['cliente_modo' => 'NUEVO', 'cliente_nombre' => 'Pedro', 'id_almacen' => 1, 'comensales' => 1];
        $this->post(route('restaurante.abrir', $mesa), $datos)->assertSessionHasNoErrors()->assertRedirect();
        $cuenta = VentaEnEspera::findOrFail($mesa->fresh()->cuenta_abierta_id);
        $this->assertEquals('Pedro', $cuenta->cliente->nombre_cliente);
        $this->assertEquals(1, $cuenta->cliente->id_tienda);
        $this->assertNull($cuenta->cliente->dni);
        $this->postJson(route('restaurante.abrir', $mesa), $datos)->assertUnprocessable();
        $this->assertEquals(1, DB::table('clientes')->where('nombre_cliente', 'Pedro')->count());
    }

    public function test_cobro_ocasional_conserva_nombre_en_comprobante_y_usa_consumidor_final(): void
    {
        $this->cobrarClienteOcasional();
    }

    public function test_cobro_ocasional_con_id_manual_y_last_insert_id_cero_como_mysql(): void
    {
        $conexion = DB::connection();
        $procesador = $conexion->getPostProcessor();
        $conexion->setPostProcessor(new class extends \Illuminate\Database\Query\Processors\SQLiteProcessor {
            public function processInsertGetId(\Illuminate\Database\Query\Builder $query, $sql, $values, $sequence = null)
            {
                $id = parent::processInsertGetId($query, $sql, $values, $sequence);
                // MySQL devuelve cero al insertar una clave explícita sin AUTO_INCREMENT.
                return $query->from === 'clientes' ? 0 : $id;
            }
        });
        try {
            $this->cobrarClienteOcasional();
        } finally {
            $conexion->setPostProcessor($procesador);
        }
    }

    private function cobrarClienteOcasional(): void
    {
        DB::table('clientes')->delete(); $mesa = $this->mesa();
        $this->post(route('restaurante.abrir', $mesa), ['cliente_modo' => 'OCASIONAL', 'cliente_nombre' => 'Invitado Luis', 'id_almacen' => 1, 'comensales' => 1])->assertSessionHasNoErrors();
        $cuenta = VentaEnEspera::findOrFail($mesa->fresh()->cuenta_abierta_id);
        $consumo = $this->consumo(); $consumo['id_cliente'] = 0;
        $this->putJson(route('restaurante.update', $cuenta), $consumo)->assertOk();
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        $cobro = $this->cobro($cuenta->fresh()); $cobro['datos_cliente'] = 0;
        $this->post(route('punto.store'), $cobro)->assertSessionHasNoErrors()->assertRedirect(route('punto.index'));
        $this->assertDatabaseHas('clientes', ['id_tienda' => 1, 'nombre_cliente' => 'Consumidor final']);
        $this->assertDatabaseMissing('clientes', ['nombre_cliente' => 'Invitado Luis']);
        $this->assertDatabaseHas('punto_venta', ['cliente_ocasional' => 'Invitado Luis', 'total' => 200]);
        $clienteId = DB::table('clientes')->where('nombre_cliente', 'Consumidor final')->value('id_cliente');
        $this->assertGreaterThan(0, $clienteId);
        $this->assertDatabaseHas('punto_venta', ['id_cliente' => $clienteId, 'creado_por' => $this->admin->id]);
        $this->assertDatabaseCount('punto_venta', 1);
        $this->assertDatabaseHas('stock_almacenes', ['id_articulo' => 1, 'stock_actual' => 8]);
        $this->get(route('punto.index'))->assertOk()->assertSee('Invitado Luis')
            ->assertViewHas('factura', fn ($factura) => (float) $factura->subtotal === 200.0)
            ->assertSee('N.º A-'.now()->year.'-000001')->assertSee('data-ticket-subtotal>200,00', false)
            ->assertSee('Imprimir ticket')->assertDontSee('Factura / Comprobante')->assertDontSee('ticket-print');
        $this->assertNull($mesa->fresh()->cuenta_abierta_id);
    }

    public function test_ocasional_no_permite_credito_y_nuevo_sin_nombre_no_crea_datos(): void
    {
        $mesa = $this->mesa();
        $this->postJson(route('restaurante.abrir', $mesa), ['cliente_modo' => 'NUEVO', 'id_almacen' => 1, 'comensales' => 1])->assertUnprocessable();
        $this->assertDatabaseCount('ventas_en_espera', 0);
        $this->post(route('restaurante.abrir', $mesa), ['cliente_modo' => 'OCASIONAL', 'id_almacen' => 1, 'comensales' => 1])->assertSessionHasNoErrors();
        $cuenta = VentaEnEspera::findOrFail($mesa->fresh()->cuenta_abierta_id);
        $cobro = $this->cobro($cuenta); $cobro['datos_cliente'] = 0; $cobro['venta_credito'] = 1;
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        $this->postJson(route('punto.store'), $cobro)->assertUnprocessable();
        $this->assertDatabaseCount('punto_venta', 0);
        $this->assertDatabaseCount('clientes', 1);
    }

    private function enviarComanda(VentaEnEspera $cuenta, ?string $clave = null)
    {
        return $this->postJson(route('restaurante.comandas.store', $cuenta), [
            'version' => $cuenta->fresh()->version, 'clave_envio' => $clave ?? (string) \Illuminate\Support\Str::uuid(),
        ]);
    }

    public function test_comanda_con_dos_preparaciones_y_envio_repetido_no_duplica(): void
    {
        $cuenta = $this->abrir($this->mesa()); $datos = $this->consumo();
        $datos['articulos'] = [
            ['id_articulo'=>1, 'cantidad'=>1, 'nota'=>'Sin vegetales', 'linea_id'=>(string) \Illuminate\Support\Str::uuid()],
            ['id_articulo'=>1, 'cantidad'=>1, 'nota'=>'Con todo', 'linea_id'=>(string) \Illuminate\Support\Str::uuid()],
        ];
        $this->putJson(route('restaurante.update', $cuenta), $datos)->assertOk();
        $this->assertEquals(200, $cuenta->fresh()->totales['total']);
        $clave = (string) \Illuminate\Support\Str::uuid();
        $this->enviarComanda($cuenta, $clave)->assertOk()->assertJsonPath('creada', true);
        $comanda = \App\Models\ComandaRestaurante::firstOrFail();
        $this->assertCount(2, $comanda->lineas);
        $this->assertEquals(['Sin vegetales','Con todo'], array_column($comanda->lineas, 'nota'));
        $this->enviarComanda($cuenta, $clave)->assertOk()->assertJsonPath('creada', false);
        $this->enviarComanda($cuenta)->assertOk()->assertJsonPath('codigo', null);
        $this->assertDatabaseCount('comandas_restaurante', 1);
        $this->assertDatabaseCount('punto_venta', 0);
        $this->assertDatabaseCount('historial_cajas', 0);
        $this->assertDatabaseHas('stock_almacenes', ['id_articulo'=>1,'stock_actual'=>10]);
        $this->get(route('restaurante.cocina'))->assertOk()->assertSee('Sin vegetales')->assertSee('Mesa 1');
        $this->get(route('restaurante.comandas.show', $comanda))->assertOk()->assertSee('Sin vegetales')->assertSee('Imprimir comanda');
    }

    public function test_cambios_se_envian_como_diferencias_y_no_modifican_comanda_anterior(): void
    {
        $cuenta = $this->abrir($this->mesa()); $datos = $this->consumo();
        $datos['articulos'][0]['nota'] = 'Sin vegetales';
        $this->putJson(route('restaurante.update', $cuenta), $datos)->assertOk();
        $this->enviarComanda($cuenta)->assertOk();
        $original = \App\Models\ComandaRestaurante::firstOrFail();
        $antes = $original->lineas;
        $datos = $this->consumo($cuenta->fresh()->version, 3); $datos['articulos'][0]['nota'] = 'Sin queso';
        $this->putJson(route('restaurante.update', $cuenta), $datos)->assertOk();
        $this->enviarComanda($cuenta)->assertOk();
        $cambio = \App\Models\ComandaRestaurante::latest('id')->firstOrFail();
        $this->assertEquals('CAMBIO', $cambio->tipo);
        $this->assertEquals(3, collect($cambio->lineas)->where('nota','Sin queso')->first()['cantidad']);
        $this->assertEquals(-2, collect($cambio->lineas)->where('nota','Sin vegetales')->first()['cantidad']);
        $this->assertEquals($antes, $original->fresh()->lineas);
        $this->enviarComanda($cuenta)->assertOk()->assertJsonPath('codigo', null);
        $this->assertDatabaseCount('comandas_restaurante', 2);
    }

    public function test_cocina_controla_estados_y_version_y_conserva_historial(): void
    {
        $cuenta = $this->abrir($this->mesa()); $this->putJson(route('restaurante.update',$cuenta),$this->consumo())->assertOk();
        $this->enviarComanda($cuenta)->assertOk(); $comanda = \App\Models\ComandaRestaurante::firstOrFail();
        $this->patchJson(route('restaurante.comandas.update',$comanda),['version'=>1,'estado'=>'LISTA'])->assertUnprocessable();
        foreach(['PREPARANDO','LISTA','ENTREGADA'] as $indice=>$estado) {
            $this->patch(route('restaurante.comandas.update',$comanda),['version'=>$indice+1,'estado'=>$estado])->assertSessionHasNoErrors()->assertRedirect(route('restaurante.cocina'));
        }
        $this->patchJson(route('restaurante.comandas.update',$comanda),['version'=>1,'estado'=>'PREPARANDO'])->assertUnprocessable();
        $this->assertEquals('ENTREGADA',$comanda->fresh()->estado);
        $this->get(route('restaurante.cocina'))->assertOk()->assertDontSee($comanda->codigo());
        $this->get(route('restaurante.cocina',['ver'=>'todas']))->assertOk()->assertSee($comanda->codigo());
    }

    public function test_anular_cuenta_avisa_a_cocina_y_no_resucita_comandas(): void
    {
        $mesa=$this->mesa(); $cuenta=$this->abrir($mesa); $this->putJson(route('restaurante.update',$cuenta),$this->consumo())->assertOk();
        $this->enviarComanda($cuenta)->assertOk(); $original=\App\Models\ComandaRestaurante::firstOrFail();
        $this->post(route('restaurante.cancelar',$cuenta),['version'=>$cuenta->fresh()->version])->assertSessionHasNoErrors();
        $aviso=\App\Models\ComandaRestaurante::latest('id')->firstOrFail();
        $this->assertEquals('ANULADA',$original->fresh()->estado);
        $this->assertEquals('CANCELACION',$aviso->tipo);
        $this->assertEquals(-2,$aviso->lineas[0]['cantidad']);
        $this->patchJson(route('restaurante.comandas.update',$original),['version'=>1,'estado'=>'PREPARANDO'])->assertUnprocessable();
        $this->get(route('restaurante.cocina'))->assertOk()->assertSee('Detener la preparación');
        $this->patch(route('restaurante.comandas.update',$aviso),['version'=>1,'estado'=>'ENTREGADA'])->assertSessionHasNoErrors();
        $this->enviarComanda($cuenta)->assertUnprocessable();
        $this->assertNull($mesa->fresh()->cuenta_abierta_id);
        $this->assertDatabaseHas('stock_almacenes',['id_articulo'=>1,'stock_actual'=>10]);
    }

    public function test_cobro_con_lineas_del_mismo_producto_conserva_consumo_y_no_reenvia(): void
    {
        $cuenta=$this->abrir($this->mesa()); $datos=$this->consumo();
        $datos['articulos']=[['id_articulo'=>1,'cantidad'=>1,'nota'=>'Sin vegetales'],['id_articulo'=>1,'cantidad'=>1,'nota'=>'Con todo']];
        $this->putJson(route('restaurante.update',$cuenta),$datos)->assertOk(); $this->enviarComanda($cuenta)->assertOk();
        $this->postJson(route('cajas.abrir'),['id_caja'=>1])->assertCreated();
        $cobro=$this->cobro($cuenta->fresh());$cobro['datos_venta']=json_encode($datos['articulos']);
        $this->post(route('punto.store'),$cobro)->assertSessionHasNoErrors()->assertRedirect(route('punto.index'));
        $this->assertDatabaseCount('comandas_restaurante',1);
        $this->assertDatabaseCount('punto_venta_detalles',2);
        $this->assertDatabaseHas('stock_almacenes',['id_articulo'=>1,'stock_actual'=>8]);
        $this->enviarComanda($cuenta)->assertUnprocessable();
    }

    public function test_notas_validas_y_permisos_de_cocina_no_se_pueden_saltar(): void
    {
        $cuenta=$this->abrir($this->mesa()); $datos=$this->consumo();$datos['articulos'][0]['nota']=str_repeat('x',241);
        $this->putJson(route('restaurante.update',$cuenta),$datos)->assertUnprocessable();
        $this->putJson(route('restaurante.update',$cuenta),$this->consumo())->assertOk();$this->enviarComanda($cuenta)->assertOk();
        $c=\App\Models\ComandaRestaurante::firstOrFail();
        $this->admin->syncRoles([]);$this->admin->forceFill(['permisos_operativos'=>['ventas'=>['ver']]])->save();$this->actingAs($this->admin->fresh());
        $this->get(route('restaurante.cocina'))->assertOk()->assertDontSee('Comenzar preparación');
        $this->enviarComanda($cuenta)->assertForbidden();
        $this->patchJson(route('restaurante.comandas.update',$c),['version'=>1,'estado'=>'PREPARANDO'])->assertForbidden();
        $otro=User::factory()->create(['id_empresa'=>null,'activo'=>'SI']);$t=$this->crearEmpresa($otro);
        $this->actingAs($otro->fresh())->withSession(['empresa_actual'=>$t->id_empresa,'tienda_actual'=>$t->id_tienda]);
        $this->get(route('restaurante.comandas.show',$c))->assertNotFound();
        $this->patchJson(route('restaurante.comandas.update',$c),['version'=>1,'estado'=>'PREPARANDO'])->assertNotFound();
        $this->enviarComanda($cuenta)->assertNotFound();
        $this->get(route('restaurante.cocina'))->assertForbidden()->assertDontSee($c->codigo());
    }

    public function test_separar_tres_preparaciones_conserva_total_y_comanda_identifica_cada_una(): void
    {
        $cuenta=$this->abrir($this->mesa());$datos=$this->consumo();
        $datos['articulos']=[['id_articulo'=>1,'cantidad'=>3,'nota'=>'']];
        $this->putJson(route('restaurante.update',$cuenta),$datos)->assertOk();
        $total=$cuenta->fresh()->totales['total'];
        $datos['version']=$cuenta->fresh()->version;
        $datos['articulos']=collect(['Sin vegetales','Sin mayonesa',''])->map(fn($nota)=>['id_articulo'=>1,'cantidad'=>1,'nota'=>$nota,'linea_id'=>(string)\Illuminate\Support\Str::uuid()])->all();
        $this->putJson(route('restaurante.update',$cuenta),$datos)->assertOk();
        $this->assertEquals($total,$cuenta->fresh()->totales['total']);
        $this->enviarComanda($cuenta)->assertOk();$c=\App\Models\ComandaRestaurante::firstOrFail();
        $this->assertCount(3,$c->lineas);
        $this->get(route('restaurante.comandas.show',$c))->assertOk()->assertSee('Sin vegetales')->assertSee('Sin mayonesa')->assertSee('Preparación normal')->assertSee('Pedido inicial');
        $this->assertDatabaseHas('stock_almacenes',['id_articulo'=>1,'stock_actual'=>10]);
    }

    public function test_comanda_distingue_adiciones_de_cambios_y_retiros(): void
    {
        $cuenta=$this->abrir($this->mesa());$datos=$this->consumo(1,1);
        $this->putJson(route('restaurante.update',$cuenta),$datos)->assertOk();$this->enviarComanda($cuenta)->assertOk();
        $datos=$this->consumo($cuenta->fresh()->version,3);
        $this->putJson(route('restaurante.update',$cuenta),$datos)->assertOk();$this->enviarComanda($cuenta)->assertOk();
        $adicion=\App\Models\ComandaRestaurante::latest('id')->firstOrFail();
        $this->get(route('restaurante.comandas.show',$adicion))->assertOk()->assertSee('Productos añadidos')->assertSee('Preparar solo estas unidades adicionales')->assertDontSee('Retirar o corregir');
        $datos=$this->consumo($cuenta->fresh()->version,3);$datos['articulos'][0]['nota']='Sin mayonesa';
        $this->putJson(route('restaurante.update',$cuenta),$datos)->assertOk();$this->enviarComanda($cuenta)->assertOk();
        $cambio=\App\Models\ComandaRestaurante::latest('id')->firstOrFail();
        $this->get(route('restaurante.comandas.show',$cambio))->assertOk()->assertSee('Cambios de preparación')->assertSee('Retirar o corregir')->assertSee('Preparar estas unidades');
    }
}
