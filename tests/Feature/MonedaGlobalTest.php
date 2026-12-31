<?php
namespace Tests\Feature;

use App\Models\{User, Moneda, ArticulosModel, CuentaBancaria, CajaChica};
use App\Services\{CrearEmpresaInicial, PreciosCatalogo, MonedaDelNegocio};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MonedaGlobalTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    protected function setUp(): void
    {
        parent::setUp(); $this->travelTo(\Carbon\CarbonImmutable::parse('2026-11-16 16:00:00','UTC'));
        $this->admin=User::factory()->create(['id_empresa'=>null,'activo'=>'SI']);
        app(CrearEmpresaInicial::class)->ejecutar($this->admin,['nombre_empresa'=>'Empresa moneda','razon_social'=>'Empresa moneda','rif'=>'J-12345678-9','direccion'=>'Caracas','ciudad'=>'Caracas','estado'=>'DC','telefono'=>'04141234567']);
        $this->admin=$this->admin->fresh(); $this->actingAs($this->admin)->withSession(['empresa_actual'=>1,'tienda_actual'=>1]);
        DB::table('tasas_bcv')->insert(['fecha_valor'=>'2026-11-16','bs_por_usd'=>100,'verificada_en'=>now(),'fuente'=>\App\Services\TasaBcv::FUENTE]);
    }
    private function datos(float $precio=2500): array
    {
        return ['nombre_articulo'=>'Artículo de prueba','descripcion_articulo'=>'Descripción','tipo_articulo'=>'PRODUCTO','id_categoria'=>0,'id_unidad'=>0,'id_iva'=>1,'precio'=>$precio,'precio_mayor'=>2000,'precio_compra'=>1000,'activo'=>1,'moneda_precio'=>app(PreciosCatalogo::class)->base(1)];
    }
    private function dolar(): Moneda { return Moneda::where('id_tienda',1)->where('abreviatura_moneda','USD')->firstOrFail(); }
    private function producto(): ArticulosModel
    {
        $this->post(route('articulos.store'),$this->datos())->assertSessionHasNoErrors();
        return ArticulosModel::firstOrFail();
    }
    public function test_la_moneda_elegida_se_aplica_al_catalogo_y_a_nuevos_precios_sin_cambiar_historial(): void
    {
        $p=$this->producto();
        DB::table('facturas')->insert(['id_factura'=>1,'id_tienda'=>1,'tipo'=>'VENT','origen'=>'0','codigo_factura'=>'ANT-1','total'=>2500,'impuesto'=>0,'descuento'=>0,'envio'=>0,'moneda_operacion'=>'VES','bcv_bs_por_usd'=>90,'bcv_fecha_valor'=>'2026-11-10','fecha_creacion'=>now(),'creado_por'=>$this->admin->id]);
        $b=CuentaBancaria::create(['id_tienda'=>1,'id_empresa'=>1,'nombre'=>'Banco Bs','banco'=>'BDV','moneda'=>'VES','saldo'=>500,'creado_por'=>$this->admin->id]);
        $this->post(route('monedas.principal',$this->dolar()))->assertSessionHasNoErrors();
        $this->assertEquals('USD',app(PreciosCatalogo::class)->base(1));
        $this->assertEquals(25,$p->fresh()->precio); $this->assertEquals(10,$p->fresh()->precio_compra); $this->assertEquals(20,$p->fresh()->tarifa_distribuidor);
        $this->assertDatabaseHas('facturas',['id_factura'=>1,'total'=>2500,'moneda_operacion'=>'VES','bcv_bs_por_usd'=>90]);
        $this->assertEquals('VES',$b->fresh()->moneda); $this->assertEquals(500,$b->fresh()->saldo);
        $this->assertDatabaseHas('cambios_moneda_catalogo',['id_tienda'=>1,'moneda_anterior'=>'VES','moneda_nueva'=>'USD','bcv_bs_por_usd'=>100,'productos'=>1]);
        $respaldo=DB::table('cambios_moneda_catalogo_precios')->first();
        $this->assertEquals(2500,json_decode($respaldo->precios_anteriores,true)['precio']);
        $this->assertEquals(25,json_decode($respaldo->precios_nuevos,true)['precio']);
        $this->get(route('articulos.create'))->assertOk()->assertSee('Precios en USD')->assertSee('Equivalente en bolívares')->assertSee('data-factor="100"',false);
        $this->get(route('articulos.edit',$p->getKey()))->assertOk()->assertSee('Precios en USD')->assertSee('value="25"',false);
        $d=$this->datos(15); $d['precio_compra']=5; $d['precio_mayor']=12;
        $this->post(route('articulos.store'),$d)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('articulos',['id_articulo'=>2,'precio'=>15,'precio_compra'=>5]);
        $this->get(route('articulos.index'))->assertOk()->assertSee('USD 15,00')->assertSee('VES 1.500,00');
        $this->get(route('punto.index'))->assertOk()->assertSee('data-moneda="USD"',false);
        $this->get(route('ordenes-compra.create'))->assertOk()->assertSee('data-moneda="USD"',false);
    }
    public function test_el_precio_en_dolares_permanece_fijo_cuando_cambia_el_bcv(): void
    {
        $p=$this->producto(); $this->post(route('monedas.principal',$this->dolar()))->assertSessionHasNoErrors();
        DB::table('tasas_bcv')->where('fecha_valor','2026-11-16')->update(['bs_por_usd'=>120]);
        $this->assertEquals(25,$p->fresh()->precio);
        $this->assertEquals(120,app(PreciosCatalogo::class)->paraOperacion(1,'VES'));
        $this->get(route('articulos.create'))->assertOk()->assertSee('data-factor="120"',false);
        $this->post(route('monedas.principal',$this->dolar()))->assertSessionHasNoErrors();
        $this->assertEquals(25,$p->fresh()->precio); $this->assertDatabaseCount('cambios_moneda_catalogo',1);
        $this->assertEquals('USD',app(PreciosCatalogo::class)->principal(1));
        $bs=Moneda::where('id_tienda',1)->where('abreviatura_moneda','VES')->firstOrFail();
        $this->post(route('monedas.principal',$bs))->assertSessionHasNoErrors();
        $this->assertEquals(3000,$p->fresh()->precio);
    }
    public function test_sin_bcv_el_cambio_con_productos_falla_sin_renombrar_ni_convertir_importes(): void
    {
        $p=$this->producto(); DB::table('tasas_bcv')->delete();
        $this->post(route('monedas.principal',$this->dolar()))->assertSessionHasErrors('moneda');
        $this->assertEquals(2500,$p->fresh()->precio); $this->assertEquals('VES',app(PreciosCatalogo::class)->principal(1));
        $this->assertDatabaseCount('cambios_moneda_catalogo',0);
    }
    public function test_una_pagina_abierta_con_la_moneda_anterior_no_sobrescribe_los_precios_nuevos(): void
    {
        $p=$this->producto(); $viejo=$this->datos();
        $this->post(route('monedas.principal',$this->dolar()))->assertSessionHasNoErrors();
        $this->put(route('articulos.update',$p->getKey()),$viejo)->assertSessionHasErrors('moneda_precio');
        $this->post(route('articulos.store'),$viejo)->assertSessionHasErrors('moneda_precio');
        $this->assertEquals(25,$p->fresh()->precio); $this->assertDatabaseCount('articulos',1);
    }
    public function test_la_conversion_es_por_sucursal_y_la_normalizacion_es_idempotente(): void
    {
        $p=$this->producto();
        $otro=User::factory()->create(['id_empresa'=>null,'activo'=>'SI']);
        app(CrearEmpresaInicial::class)->ejecutar($otro,['nombre_empresa'=>'Otra empresa','razon_social'=>'Otra empresa','rif'=>'J-98765432-1','direccion'=>'Caracas','ciudad'=>'Caracas','estado'=>'DC','telefono'=>'04141234567']);
        $this->actingAs($otro->fresh())->withSession(['empresa_actual'=>2,'tienda_actual'=>2]);
        $datosAjeno=$this->datos(999);$datosAjeno['id_iva']=DB::table('impuestos')->where('id_tienda',2)->where('porcentaje',16)->value('id_impuesto');
        $this->post(route('articulos.store'),$datosAjeno)->assertRedirect(route('articulos.index'))->assertSessionHasNoErrors();
        $idAjeno=ArticulosModel::where('id_tienda',2)->value('id_articulo');
        $this->actingAs($this->admin)->withSession(['empresa_actual'=>1,'tienda_actual'=>1]);
        $this->post(route('monedas.principal',$this->dolar()))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('articulos',['id_articulo'=>$idAjeno,'precio'=>999]);
        $this->artisan('monedas:unificar-catalogo',['--aplicar'=>true,'--tienda'=>1])->assertSuccessful();
        $this->assertDatabaseCount('cambios_moneda_catalogo',1); $this->assertEquals(25,$p->fresh()->precio);
    }
    public function test_precios_pequenos_conservan_precision_y_son_editables(): void
    {
        $d=$this->datos(1);$d['precio_compra']=.4;$d['precio_mayor']=null;
        $this->post(route('articulos.store'),$d)->assertSessionHasNoErrors();
        DB::table('tasas_bcv')->update(['bs_por_usd'=>900]);
        $this->post(route('monedas.principal',$this->dolar()))->assertSessionHasNoErrors();
        $p=ArticulosModel::firstOrFail();$this->assertEquals(.001111,$p->precio);
        $this->get(route('articulos.edit',$p->getKey()))->assertOk()->assertSee('step="0.000001"',false);
        $actual=$this->datos(.001111);$actual['precio_compra']=.000444;
        $this->put(route('articulos.update',$p->getKey()),$actual)->assertSessionHasNoErrors();
    }
}
