<?php

namespace Tests\Feature;

use App\Models\{ArticulosModel, ImpuestosModel, User};
use App\Services\CrearEmpresaInicial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreciosIvaTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    private int $iva;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        app(CrearEmpresaInicial::class)->ejecutar($this->admin, ['nombre_empresa' => 'Precios', 'razon_social' => 'Precios', 'rif' => 'J-12345678-9', 'direccion' => 'Caracas', 'ciudad' => 'Caracas', 'estado' => 'DC', 'telefono' => '04141234567']);
        $this->actingAs($this->admin->fresh())->withSession(['empresa_actual' => 1, 'tienda_actual' => 1]);
        $this->iva = ImpuestosModel::where('id_tienda', 1)->where('porcentaje', 16)->value('id_impuesto');
    }

    private function datos(array $cambios = []): array
    {
        return array_replace(['nombre_articulo' => 'Producto', 'descripcion_articulo' => 'Prueba de precios', 'id_categoria' => 0, 'id_unidad' => 0, 'id_iva' => $this->iva, 'tipo_articulo' => 'PRODUCTO', 'precio' => 116, 'precio_mayor' => 92.8, 'precio_compra' => 50, 'precio_iva' => 'INCLUIDO', 'activo' => 1], $cambios);
    }

    public function test_incluido_guarda_base_para_no_cobrar_iva_dos_veces(): void
    {
        $this->post(route('articulos.store'), $this->datos())->assertRedirect(route('articulos.index'))->assertSessionHasNoErrors();
        $p = ArticulosModel::firstOrFail();
        $this->assertEquals(100, $p->precio);
        $this->assertEquals(116, $p->tarifa_publico);
        $this->assertEquals(80, $p->tarifa_distribuidor);
        $this->assertEquals(50, $p->precio_compra);
        $this->get(route('articulos.edit', $p))->assertOk()->assertSee('IVA incluido')->assertSee('El cliente paga por unidad');
        $this->put(route('articulos.update', $p), $this->datos(['precio' => 100, 'precio_mayor' => 80, 'precio_iva' => 'EXCLUIDO']))->assertSessionHasNoErrors();
        $this->assertEquals(100, $p->fresh()->precio);
    }

    public function test_sin_iva_y_formularios_anteriores_conservan_importes(): void
    {
        $datos = $this->datos(['precio' => 100, 'precio_mayor' => null]); unset($datos['precio_iva']);
        $this->post(route('articulos.store'), $datos)->assertSessionHasNoErrors()->assertRedirect(route('articulos.index'));
        $this->assertEquals(100, ArticulosModel::firstOrFail()->precio);
        $this->assertNull(ArticulosModel::firstOrFail()->tarifa_distribuidor);
    }

    public function test_editar_incluido_y_porcentaje_de_impuesto_distinto(): void
    {
        $this->post(route('articulos.store'), $this->datos())->assertSessionHasNoErrors(); $p = ArticulosModel::firstOrFail();
        $iva8 = ImpuestosModel::where('id_tienda', 1)->where('porcentaje', 8)->firstOrFail();
        $this->put(route('articulos.update', $p), $this->datos(['id_iva' => $iva8->id_impuesto, 'precio' => 216, 'precio_mayor' => 108]))->assertSessionHasNoErrors();
        $this->assertEquals(200, $p->fresh()->precio);
        $this->assertEquals(100, $p->fresh()->tarifa_distribuidor);
    }

    public function test_exento_no_resta_impuesto_y_modalidad_invalida_no_guarda(): void
    {
        $exento = ImpuestosModel::where('id_tienda', 1)->where('porcentaje', 0)->firstOrFail();
        $this->post(route('articulos.store'), $this->datos(['id_iva' => $exento->id_impuesto]))->assertSessionHasNoErrors();
        $this->assertEquals(116, ArticulosModel::firstOrFail()->precio);
        $this->postJson(route('articulos.store'), $this->datos(['precio_iva' => 'OTRO']))->assertUnprocessable();
        $this->assertDatabaseCount('articulos', 1);
    }

    public function test_impuesto_de_otra_sucursal_no_se_puede_utilizar(): void
    {
        $otro = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        $t = app(CrearEmpresaInicial::class)->ejecutar($otro, ['nombre_empresa' => 'Otro', 'razon_social' => 'Otro', 'rif' => 'J-12345678-8', 'direccion' => 'Caracas', 'ciudad' => 'Caracas', 'estado' => 'DC', 'telefono' => '04141234567']);
        $otroIva = ImpuestosModel::where('id_tienda', $t->id_tienda)->where('porcentaje', 16)->value('id_impuesto');
        $this->postJson(route('articulos.store'), $this->datos(['id_iva' => $otroIva]))->assertNotFound();
        $this->assertDatabaseCount('articulos', 0);
    }

    public function test_catalogo_web_muestra_el_precio_final_y_pos_no_duplica_el_iva(): void
    {
        $this->post(route('articulos.store'), $this->datos(['tipo_articulo' => 'SERVICIO']))->assertSessionHasNoErrors();
        $p = ArticulosModel::firstOrFail();
        $tienda = \App\Models\TiendasModel::findOrFail(1);
        $config = \App\Models\TiendaWebConfiguracion::updateOrCreate(['id_tienda' => 1], ['id_almacen' => 1, 'moneda' => 'VES', 'activa' => true]);
        $catalogo = app(\App\Services\GestionPedidosWeb::class)->catalogo($tienda, $config);
        $this->assertEquals(116, $catalogo->firstWhere('id_articulo', $p->id_articulo)->precio_web);
        \Illuminate\Support\Facades\DB::table('clientes')->insert(['id_cliente' => 1, 'id_tienda' => 1, 'nombre_cliente' => 'Mostrador', 'direccion' => 'Caracas', 'telefono' => '04141234567', 'correo' => 'cliente@example.test', 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        \App\Models\Metodos_PagosModel::create(['id_metodo' => 1, 'id_tienda' => 1, 'nombre_metodo' => 'Efectivo', 'activo' => 'SI', 'datos_configurados' => ['tipo' => 'EFECTIVO'], 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        $this->post(route('punto.store'), ['datos_cliente' => 1, 'datos_almacen' => 1, 'id_caja' => 1, 'id_historial_caja' => 1,
            'datos_venta' => json_encode([['id_articulo' => $p->id_articulo, 'cantidad' => 1]]),
            'datos_totales' => json_encode([['total' => 116, 'subtotal' => 100, 'impuesto' => 16, 'descuento' => 0, 'envio' => 0]]),
            'datos_pagados' => '{}', 'datos_pagos' => json_encode([['id_metodo' => 1, 'cantidad' => 116]])])->assertSessionHasNoErrors()->assertRedirect(route('punto.index'));
        $this->assertDatabaseHas('punto_venta', ['subtotal' => 100, 'impuesto' => 16, 'total' => 116]);
        $this->assertDatabaseHas('punto_venta_detalles', ['id_articulo' => $p->id_articulo, 'precio' => 100]);
    }
}
