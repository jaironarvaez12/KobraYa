<?php

namespace Tests\Feature;

use App\Models\Punto_Venta_DetallesModel;
use App\Models\User;
use App\Services\ReporteRentabilidad;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RentabilidadTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        foreach ([1, 2] as $id) {
            $ubicacion = ['direccion' => 'Caracas', 'codigo_postal' => '1010', 'poblacion' => 'Caracas',
                'provincia' => 'DC', 'telefono' => '1', 'fecha_creacion' => now(), 'creado_por' => 'test'];
            DB::table('empresas')->insert([...$ubicacion, 'id_empresa' => $id, 'nombre' => 'Empresa '.$id,
                'razon_social' => 'Empresa '.$id, 'nif' => 'J-'.$id]);
            DB::table('tiendas')->insert([...$ubicacion, 'id_empresa' => $id, 'id_tienda' => $id,
                'nombre' => 'Sucursal '.$id, 'moneda_catalogo' => 'USD', 'estado_plataforma' => 'ACTIVA']);
            DB::table('almacenes')->insert([...$ubicacion, 'id_tienda' => $id, 'id_almacen' => $id, 'nombre_almacen' => 'Principal']);
            DB::table('clientes')->insert(['id_cliente' => $id, 'id_tienda' => $id, 'nombre_cliente' => 'Cliente',
                'correo' => 'cliente'.$id.'@test.test', 'telefono' => '1', 'direccion' => 'Caracas',
                'fecha_creacion' => now(), 'creado_por' => 'test', 'activo' => 'SI']);
            DB::table('suscripciones')->insert(['id_tienda' => $id, 'estado' => 'ACTIVA',
                'inicia_en' => now()->subDay(), 'vence_en' => now()->addMonth(), 'migrada' => true]);
        }
        foreach ([1, 2] as $id) {
            DB::table('categorias')->insert(['id_categoria' => $id, 'id_tienda' => 1, 'nombre_categoria' => 'Categoría',
                'fecha_creacion' => now(), 'creado_por' => 'test']);
            DB::table('unidades')->insert(['id_unidad' => $id, 'id_tienda' => 1, 'nombre_unidad' => 'Unidad',
                'abreviatura_unidad' => 'Ud', 'fecha_creacion' => now(), 'creado_por' => 'test']);
            DB::table('articulos')->insert(['id_articulo' => $id, 'id_tienda' => 1, 'nombre_articulo' => 'Producto '.$id,
                'descripcion_articulo' => 'Producto', 'id_categoria' => $id, 'id_unidad' => $id,
                'precio' => 10, 'precio_compra' => $id === 1 ? 3 : 12, 'estatus' => 'ACTIVO', 'activo' => 'SI',
                'fecha_creacion' => now(), 'creado_por' => 'test']);
        }
        $this->administrador = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $this->administrador->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert(['id_usuario_tienda' => 1, 'id_usuario' => $this->administrador->id,
            'id_tienda' => 1, 'activo' => 'SI']);
        $this->actingAs($this->administrador)->withSession(['empresa_actual' => 1, 'tienda_actual' => 1]);
    }

    public function test_conserva_costos_aplica_descuentos_y_separa_monedas_sin_duplicar_facturas(): void
    {
        $this->venta(1, 'USD', 2);
        $this->detalle(1, 1, 1, 1, 10);
        $this->detalle(2, 1, 2, 1, 10);
        DB::table('articulos')->where('id_articulo', 1)->update(['precio_compra' => 100]);
        DB::table('facturas')->insert(['id_factura' => 1, 'id_tienda' => 1, 'codigo_factura' => 'F1', 'origen' => '1',
            'tipo' => 'VENT', 'creado_por' => 'test', 'fecha_creacion' => now(), 'total' => 18]);
        $this->venta(2, 'VES');
        $this->detalle(3, 2, 1, 1, 1000, false);
        DB::table('punto_venta_detalles')->where('id_venta_detalles', 3)->update(['costo_unitario' => 300]);
        $this->venta(3, 'USD', 0, 'ANULADO');
        $this->detalle(4, 3, 1, 1, 500);
        $this->venta(4, 'USD', 0, 'CERRADO', 2);
        $this->detalle(5, 4, 1, 1, 999, false);

        $reporte = $this->reporte();
        $usd = $reporte['resumen']->firstWhere('moneda', 'USD');
        $this->assertEquals(18, $usd['ingresos']);
        $this->assertEquals(15, $usd['costo']);
        $this->assertEquals(3, $usd['ganancia']);
        $this->assertSame(1, $usd['documentos']);
        $this->assertEquals(-3, $reporte['productos']->firstWhere('id_articulo', 2)['ganancia']);
        $this->assertEquals(700, $reporte['resumen']->firstWhere('moneda', 'VES')['ganancia']);
        $this->assertDatabaseHas('punto_venta_detalles', ['id_venta_detalles' => 1, 'costo_unitario' => 3]);
    }

    public function test_costos_antiguos_quedan_pendientes_y_los_descuentos_cierran_al_centavo(): void
    {
        $this->venta(1, 'USD', .01);
        $this->detalle(1, 1, 1, 1, 1, false);
        $this->detalle(2, 1, 2, 1, 1, false);
        $reporte = $this->reporte();
        $this->assertEquals(1.99, $reporte['resumen']->first()['ingresos']);
        $this->assertNull($reporte['resumen']->first()['ganancia']);
        $this->assertSame(2, $reporte['resumen']->first()['lineas_sin_costo']);
        $this->assertNull($reporte['productos']->first()['costo']);
    }

    public function test_incluye_facturas_directas_y_solo_pedidos_web_confirmados(): void
    {
        DB::table('facturas')->insert(['id_factura' => 1, 'id_tienda' => 1, 'codigo_factura' => 'F1', 'origen' => '0',
            'tipo' => 'VENT', 'creado_por' => 'test', 'fecha_creacion' => now(), 'total' => 10, 'moneda_operacion' => 'USD']);
        \App\Models\Facturas_DetallesModel::create(['id_factura_detalle' => 1, 'id_factura' => 1, 'id_pedido' => 0,
            'id_articulo' => 1, 'precio' => 10, 'cantidad' => 1, 'total' => 10, 'fecha_creacion' => now(), 'creado_por' => 'test']);
        foreach (['PENDIENTE', 'CONFIRMADO', 'CANCELADO'] as $indice => $estado) {
            $pedido = \App\Models\PedidoWeb::create(['id_empresa' => 1, 'id_tienda' => 1, 'id_almacen' => 1,
                'codigo' => 'WEB-'.$indice, 'token_publico' => (string) \Illuminate\Support\Str::uuid(),
                'estado' => $estado, 'cliente_nombre' => 'Cliente web', 'cliente_telefono' => '1',
                'moneda' => 'USD', 'subtotal' => 20, 'total' => 23, 'costo_delivery' => 3,
                'reserva_vence_en' => now()->addHour(), 'confirmado_en' => $estado === 'PENDIENTE' ? null : now()]);
            DB::table('pedidos_web_detalles')->insert(['pedido_web_id' => $pedido->id, 'id_articulo' => 1,
                'nombre' => 'Producto 1', 'cantidad' => 2, 'precio_unitario' => 10, 'subtotal' => 20, 'costo_unitario' => 3]);
        }
        $fila = $this->reporte()['resumen']->first();
        $this->assertEquals(30, $fila['ingresos']);
        $this->assertEquals(9, $fila['costo']);
        $this->assertEquals(21, $fila['ganancia']);
        $this->assertSame(2, $fila['documentos']);
    }

    public function test_congela_el_costo_convertido_y_respeta_el_dia_de_caracas(): void
    {
        $this->venta(1, 'VES');
        DB::table('punto_venta')->where('id_venta', 1)->update(['bcv_bs_por_usd' => 400, 'fecha_creacion' => '2026-11-12 04:00:00']);
        $this->detalle(1, 1, 1, 1, 4000);
        DB::table('articulos')->where('id_articulo', 1)->update(['precio_compra' => 30]);
        $this->venta(2, 'VES');
        $this->detalle(2, 2, 1, 1, 5000, false);
        DB::table('punto_venta')->where('id_venta', 2)->update(['fecha_creacion' => '2026-11-12 03:59:59']);
        $this->venta(3, 'VES');
        $this->detalle(3, 3, 1, 1, 6000, false);
        DB::table('punto_venta')->where('id_venta', 3)->update(['fecha_creacion' => '2026-11-13 04:00:00']);
        $desde = CarbonImmutable::parse('2026-11-12', 'America/Caracas');
        $fila = app(ReporteRentabilidad::class)->generar(1, $desde, $desde->addDay())['resumen']->first();
        $this->assertEquals(4000, $fila['ingresos']);
        $this->assertEquals(1200, $fila['costo']);
        $this->assertEquals(2800, $fila['ganancia']);
    }

    public function test_reportes_exportaciones_y_panel_respetan_permisos_y_fechas(): void
    {
        $this->venta(1, 'USD');
        $this->detalle(1, 1, 1, 1, 10);
        $filtros = ['desde' => now('America/Caracas')->startOfMonth()->toDateString(), 'hasta' => now('America/Caracas')->toDateString()];
        $this->get(route('reportes.rentabilidad.index', $filtros))->assertOk()->assertSee('Producto 1');
        $this->get(route('reportes.rentabilidad.index', ['hasta' => '2026-10-31']))->assertOk();
        $this->get(route('inicio'))->assertOk()->assertSee('Ganancias y pérdidas de ventas');
        $this->get(route('reportes.rentabilidad.exportar', $filtros))->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $pdf = $this->get(route('reportes.rentabilidad.exportar', [...$filtros, 'formato' => 'pdf']))->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->getJson(route('reportes.rentabilidad.index', ['desde' => '2026-11-10', 'hasta' => '2026-11-01']))->assertUnprocessable();
        $this->administrador->syncRoles(['cajero']);
        $this->actingAs($this->administrador->fresh());
        $this->get(route('reportes.rentabilidad.index', $filtros))->assertForbidden();
        $this->get(route('reportes.rentabilidad.exportar', $filtros))->assertForbidden();
        $this->get(route('inicio'))->assertOk()->assertDontSee('Ganancias y pérdidas de ventas');
    }

    public function test_distingue_servicios_promedio_y_movimiento_sin_reclasificar_ventas_anteriores(): void
    {
        DB::table('articulos')->where('id_articulo', 2)->update(['tipo_articulo' => 'SERVICIO']);
        $this->venta(1, 'USD');
        $this->detalle(1, 1, 1, 4, 40);
        $this->detalle(2, 1, 2, 2, 40);
        $this->venta(2, 'USD');
        $this->detalle(3, 2, 1, 2, 20);
        DB::table('articulos')->where('id_articulo', 2)->update(['tipo_articulo' => 'PRODUCTO']);
        $reporte = $this->reporte();
        $fila = $reporte['resumen']->first();
        $this->assertEquals(6, $fila['unidades_productos']);
        $this->assertEquals(2, $fila['unidades_servicios']);
        $this->assertEquals(3, $fila['promedio_articulos']);
        $this->assertEquals(60, $fila['ingresos_productos']);
        $this->assertEquals(40, $fila['ingresos_servicios']);
        $this->assertDatabaseHas('punto_venta_detalles', ['id_venta_detalles' => 2, 'tipo_articulo' => 'SERVICIO']);
        $movimiento = app(ReporteRentabilidad::class)->movimiento(1, $reporte['productos'], now()->addDay());
        $this->assertEquals([1], $movimiento['mas']->pluck('id_articulo')->all());
        $this->assertEquals([2], $movimiento['sin']->pluck('id_articulo')->all());
        $filtros = ['desde' => now('America/Caracas')->toDateString(), 'hasta' => now('America/Caracas')->toDateString(), 'tipo' => 'SERVICIO'];
        $respuesta = $this->get(route('reportes.rentabilidad.index', $filtros))->assertOk();
        $this->assertCount(1, $respuesta->viewData('productos'));
        $this->assertEquals('SERVICIO', $respuesta->viewData('productos')->first()['tipo']);
        $this->getJson(route('reportes.rentabilidad.index', ['tipo' => 'OTRO']))->assertUnprocessable();
    }

    public function test_facturacion_mensual_usa_fecha_de_factura_y_costo_original_sin_sumar_venta_dos_veces(): void
    {
        $this->venta(1, 'USD');
        $this->detalle(1, 1, 1, 2, 20);
        DB::table('punto_venta')->where('id_venta', 1)->update(['fecha_creacion' => '2026-09-15 12:00:00']);
        DB::table('articulos')->where('id_articulo', 1)->update(['precio_compra' => 900]);
        DB::table('facturas')->insert(['id_factura' => 1, 'id_tienda' => 1, 'codigo_factura' => 'F1', 'origen' => '1',
            'tipo' => 'VENT', 'creado_por' => 'test', 'fecha_creacion' => '2026-10-01 04:00:00', 'total' => 26.2,
            'descuento' => 0, 'impuesto' => 3.2, 'envio' => 3, 'moneda_operacion' => 'USD']);
        DB::table('facturas_detalles')->insert(['id_factura_detalle' => 1, 'id_factura' => 1, 'id_pedido' => 1,
            'id_articulo' => 1, 'precio' => 10, 'cantidad' => 2, 'total' => 20, 'fecha_creacion' => now(), 'creado_por' => 'test']);
        $desde = CarbonImmutable::parse('2026-09-01', 'America/Caracas');
        $hasta = $desde->addMonths(3);
        $servicio = app(ReporteRentabilidad::class);
        $meses = $servicio->facturacionMensual(1, $desde, $hasta)->first()['meses'];
        $this->assertEquals(['2026-09', '2026-10', '2026-11'], $meses->pluck('mes')->all());
        $this->assertEquals(0, $meses[0]['facturado']);
        $this->assertEquals(26.2, $meses[1]['facturado']);
        $this->assertEquals(20, $meses[1]['ingresos']);
        $this->assertEquals(14, $meses[1]['ganancia']);
        $this->assertEquals(0, $meses[2]['facturado']);
        $this->assertEquals(20, $servicio->generar(1, $desde, $hasta)['resumen']->first()['ingresos']);
        DB::table('punto_venta_detalles')->update(['costo_unitario' => null]);
        $mes = $servicio->facturacionMensual(1, $desde, $hasta)->first()['meses'][1];
        $this->assertNull($mes['ganancia']);
    }

    private function venta(int $id, string $moneda, float $descuento = 0, string $estado = 'CERRADO', int $tienda = 1): void
    {
        DB::table('punto_venta')->insert(['id_venta' => $id, 'id_tienda' => $tienda, 'id_cliente' => $tienda,
            'id_almacen' => $tienda, 'subtotal' => 20, 'descuento' => $descuento, 'impuesto' => 0, 'envio' => 0,
            'total' => 20 - $descuento, 'estado_pago' => 'PAGADO', 'total_pagado' => 20 - $descuento,
            'por_pagar' => 0, 'estatus' => $estado, 'fecha_creacion' => now(), 'creado_por' => 'test',
            'moneda_operacion' => $moneda, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function detalle(int $id, int $venta, int $producto, float $cantidad, float $total, bool $conCosto = true): void
    {
        $datos = ['id_venta_detalles' => $id, 'id_venta' => $venta, 'id_articulo' => $producto,
            'precio' => $total / $cantidad, 'cantidad' => $cantidad, 'total' => $total,
            'fecha_creacion' => now(), 'creado_por' => 'test'];
        if ($conCosto) {
            Punto_Venta_DetallesModel::create($datos);
        } else {
            DB::table('punto_venta_detalles')->insert($datos);
        }
    }

    private function reporte(): array
    {
        $hoy = CarbonImmutable::now('America/Caracas');
        return app(ReporteRentabilidad::class)->generar(1, $hoy->startOfDay(), $hoy->addDay()->startOfDay());
    }
}
