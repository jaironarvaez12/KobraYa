<?php
namespace Tests\Feature;

use App\Models\{User, ArticulosModel, Metodos_PagosModel, ConfiguracionOperativa, GastoFijo, GastoOperativo, CuentaBancaria, CajaChica, CampanaMarketing, PerfilClienteCrm, PedidoWeb, TiendaWebConfiguracion, TiendasModel};
use App\Services\{CrearEmpresaInicial, ImpuestoIgtf, ProductosCompuestos, GestionPedidosWeb, GestionGastos, GestionMarketing, GestionCartera, ReporteRentabilidad};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ComercialAmpliadoTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    protected function setUp(): void
    {
        parent::setUp(); $this->travelTo(now()->setDate(2026,11,15)->setTime(15,0));
        if (DB::getDriverName() === 'sqlite') DB::getPdo()->sqliteCreateFunction('CONCAT', fn (...$partes) => implode('', $partes));
        $this->admin = User::factory()->create(['id_empresa'=>null,'activo'=>'SI']);
        app(CrearEmpresaInicial::class)->ejecutar($this->admin,['nombre_empresa'=>'Comercio','razon_social'=>'Comercio','rif'=>'J-12345678-9','direccion'=>'Caracas','ciudad'=>'Caracas','estado'=>'DC','telefono'=>'04141234567']);
        $this->admin = $this->admin->fresh(); $this->actingAs($this->admin)->withSession(['empresa_actual'=>1,'tienda_actual'=>1]);
        foreach([1,2] as $id) DB::table('clientes')->insert(['id_cliente'=>$id,'id_tienda'=>1,'nombre_cliente'=>$id===1?'Ana':'Luis','correo'=>'cliente'.$id.'@test.test','telefono'=>'04141234567','direccion'=>'Caracas','activo'=>'SI','fecha_creacion'=>now(),'creado_por'=>$this->admin->id]);
        foreach([1=>['EFECTIVO','EFECTIVO'],2=>['TRANSFERENCIA','TRANSFERENCIA']] as $id=>[$nombre,$tipo]) Metodos_PagosModel::create(['id_metodo'=>$id,'id_tienda'=>1,'nombre_metodo'=>$nombre,'datos_configurados'=>['tipo'=>$tipo],'activo'=>'SI','visible_web'=>true,'fecha_creacion'=>now(),'creado_por'=>$this->admin->id]);
        DB::table('tiendas')->where('id_tienda',1)->update(['moneda_catalogo'=>'VES']);
        DB::table('categorias')->insert(['id_categoria'=>1,'id_tienda'=>1,'nombre_categoria'=>'General','fecha_creacion'=>now(),'creado_por'=>$this->admin->id]);
        DB::table('unidades')->insert(['id_unidad'=>1,'id_tienda'=>1,'nombre_unidad'=>'Unidad','abreviatura_unidad'=>'und','fecha_creacion'=>now(),'creado_por'=>$this->admin->id]);
    }
    private function producto(int $id,string $tipo='PRODUCTO',float $precio=100,float $costo=20): ArticulosModel
    {
        $p=ArticulosModel::create(['id_articulo'=>$id,'id_tienda'=>1,'nombre_articulo'=>'Producto '.$id,'descripcion_articulo'=>'Descripción','tipo_articulo'=>$tipo,'id_categoria'=>1,'id_unidad'=>1,'precio'=>$precio,'precio_compra'=>$costo,'tipo_iva'=>1,'activo'=>'SI','estatus'=>'ACTIVO','web'=>'SI','fecha_creacion'=>now(),'creado_por'=>$this->admin->id]);
        if($tipo==='PRODUCTO') DB::table('stock_almacenes')->insert(['id_almacen'=>1,'id_articulo'=>$id,'stock_actual'=>10,'fecha_creacion'=>now(),'creado_por'=>$this->admin->id]);
        return $p;
    }
    private function igtf(): void { ConfiguracionOperativa::updateOrCreate(['id_empresa'=>1],['igtf_activo'=>true,'igtf_porcentaje'=>3]); Metodos_PagosModel::find(2)->update(['aplica_igtf'=>true]); }
    private function venta(array $articulos,array $pagos,float $total): array
    {
        return ['datos_cliente'=>1,'datos_almacen'=>1,'id_caja'=>1,'id_historial_caja'=>1,'datos_venta'=>json_encode($articulos),'datos_totales'=>json_encode([['subtotal'=>$total,'total'=>$total,'descuento'=>0,'impuesto'=>0,'envio'=>0]]),'datos_pagados'=>'{}','datos_pagos'=>json_encode($pagos)];
    }
    public function test_igtf_combinado_y_cambio_solo_gravan_la_parte_aplicada(): void
    {
        $this->igtf(); Metodos_PagosModel::find(1)->update(['aplica_igtf'=>true]);
        $r=app(ImpuestoIgtf::class)->pagos(1,[(object)['id_metodo'=>1,'cantidad'=>100],(object)['id_metodo'=>2,'cantidad'=>40]],100);
        $this->assertEquals(100,$r['base']); $this->assertEquals(3,$r['monto']); $this->assertEquals(143,$r['pagos']->sum('cantidad'));
        $this->assertEquals(1.8,$r['pagos']->last()->igtf_monto);
        ConfiguracionOperativa::where('id_empresa',1)->update(['igtf_activo'=>false]);
        $this->assertEquals(0,app(ImpuestoIgtf::class)->pagos(1,[(object)['id_metodo'=>2,'cantidad'=>100]],100)['monto']);
    }
    public function test_pos_multipago_conserva_impuesto_y_banco_real_y_no_lo_cuenta_como_ingreso(): void
    {
        $this->producto(1); $this->igtf();
        $b=CuentaBancaria::create(['id_tienda'=>1,'id_empresa'=>1,'nombre'=>'Cobros','banco'=>'BDV','moneda'=>'VES','creado_por'=>$this->admin->id]);
        Metodos_PagosModel::find(2)->update(['cuenta_bancaria_id'=>$b->id]);
        $this->postJson(route('cajas.abrir'),['id_caja'=>1])->assertCreated();
        $this->post(route('punto.store'),$this->venta([['id_articulo'=>1,'cantidad'=>1]],[['id_metodo'=>1,'cantidad'=>40],['id_metodo'=>2,'cantidad'=>60]],100))->assertSessionHasNoErrors()->assertRedirect(route('punto.index'));
        $this->assertDatabaseHas('punto_venta',['total'=>101.8,'igtf_base'=>60,'igtf_monto'=>1.8,'por_pagar'=>0]);
        $this->assertEquals(61.8,$b->fresh()->saldo);
        $this->assertDatabaseHas('punto_venta_detalles_pagos',['id_metodo'=>2,'cantidad'=>61.8,'igtf_monto'=>1.8]);
        $r=app(ReporteRentabilidad::class)->generar(1,now()->startOfDay(),now()->addDay());
        $this->assertEquals(100,$r['resumen']->first()['ingresos']);
        $this->get(route('punto.index'))->assertOk();
        $this->get(route('pedidos.show',1))->assertOk()->assertSee('IGTF');
        $this->get(route('crearfactura',1))->assertOk()->assertSee('IGTF');
        $this->assertDatabaseHas('facturas',['tipo'=>'VENT','igtf_base'=>60,'igtf_monto'=>1.8,'total'=>101.8]);
        $this->assertEquals(61.8,$b->fresh()->saldo);
    }
    public function test_pos_rechaza_pagos_duplicados_y_negativos(): void
    {
        $this->producto(1); $this->postJson(route('cajas.abrir'),['id_caja'=>1])->assertCreated();
        foreach([[['id_metodo'=>1,'cantidad'=>100],['id_metodo'=>1,'cantidad'=>1]],[['id_metodo'=>1,'cantidad'=>100],['id_metodo'=>2,'cantidad'=>-1]]] as $pagos) $this->post(route('punto.store'),$this->venta([['id_articulo'=>1,'cantidad'=>1]],$pagos,100))->assertSessionHasErrors('datos_pagos');
        $this->assertDatabaseCount('punto_venta',0);
    }
    public function test_kit_descuenta_componentes_y_anulacion_respeta_composicion_original(): void
    {
        $this->producto(1); $this->producto(2,costo:5); $kit=$this->producto(3,'COMPUESTO',150);
        app(ProductosCompuestos::class)->guardar($kit,[['id_articulo'=>1,'cantidad'=>2],['id_articulo'=>2,'cantidad'=>1]]);
        $this->assertEquals(45,app(ProductosCompuestos::class)->costo(3,1));
        $this->assertEquals(5,ArticulosModel::ArticulosAlmacen(1)->firstWhere('id_articulo',3)->stock_disponible);
        $this->postJson(route('cajas.abrir'),['id_caja'=>1])->assertCreated();
        $this->post(route('punto.store'),$this->venta([['id_articulo'=>3,'cantidad'=>2]],[['id_metodo'=>1,'cantidad'=>300]],300))->assertRedirect(route('punto.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stock_almacenes',['id_articulo'=>1,'stock_actual'=>6]);
        $this->assertDatabaseHas('punto_venta_detalles',['id_articulo'=>3,'costo_unitario'=>45,'tipo_articulo'=>'COMPUESTO']);
        app(ProductosCompuestos::class)->guardar($kit,[['id_articulo'=>1,'cantidad'=>1]]);
        $this->delete(route('pedidos.destroy',1))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stock_almacenes',['id_articulo'=>1,'stock_actual'=>10]);
        $this->assertDatabaseHas('stock_almacenes',['id_articulo'=>2,'stock_actual'=>10]);
        $this->assertDatabaseMissing('stock_almacenes',['id_articulo'=>3]);
    }
    public function test_kit_con_pieza_directa_compartida_no_sobrevende_y_revierte_toda_la_venta(): void
    {
        $this->producto(1); $kit=$this->producto(3,'COMPUESTO'); app(ProductosCompuestos::class)->guardar($kit,[['id_articulo'=>1,'cantidad'=>2]]);
        $this->postJson(route('cajas.abrir'),['id_caja'=>1])->assertCreated();
        $this->post(route('punto.store'),$this->venta([['id_articulo'=>3,'cantidad'=>5],['id_articulo'=>1,'cantidad'=>1]],[['id_metodo'=>1,'cantidad'=>600]],600))->assertSessionHasErrors();
        $this->assertDatabaseCount('punto_venta',0); $this->assertDatabaseCount('consumos_compuestos',0);
        $this->assertDatabaseHas('stock_almacenes',['id_articulo'=>1,'stock_actual'=>10]);
    }
    public function test_web_reserva_componentes_y_aplica_igtf_solo_confirma_al_vender(): void
    {
        $this->producto(1); $kit=$this->producto(3,'COMPUESTO'); app(ProductosCompuestos::class)->guardar($kit,[['id_articulo'=>1,'cantidad'=>2]]); $this->igtf();
        $config=TiendaWebConfiguracion::updateOrCreate(['id_tienda'=>1],['activa'=>true,'id_almacen'=>1,'moneda'=>'VES','reserva_minutos'=>120]);
        $gestion=app(GestionPedidosWeb::class);
        $datos=['cliente_nombre'=>'Ana','cliente_documento'=>null,'cliente_telefono'=>'04141234567','cliente_correo'=>null,'direccion_entrega'=>null,'tipo_entrega'=>'RETIRO','id_metodo_pago'=>2,'metodo_pago_nombre'=>'Transferencia','notas'=>null,'costo_delivery'=>10];
        $p=$gestion->crear(TiendasModel::find(1),$config,$datos,[['id_articulo'=>3,'cantidad'=>2]]);
        $this->assertEquals(216.3,$p->total); $this->assertDatabaseHas('reservas_inventario',['id_articulo'=>1,'cantidad'=>4,'estado'=>'ACTIVA']);
        $this->assertDatabaseHas('stock_almacenes',['id_articulo'=>1,'stock_actual'=>10]);
        $this->assertEquals(3,$gestion->catalogo(TiendasModel::find(1),$config)->firstWhere('id_articulo',3)->disponible);
        $gestion->confirmar($p,$this->admin); $this->assertDatabaseHas('stock_almacenes',['id_articulo'=>1,'stock_actual'=>6]);
        $gestion->cancelar($p->fresh(),$this->admin); $this->assertDatabaseHas('stock_almacenes',['id_articulo'=>1,'stock_actual'=>10]);
    }
    public function test_gasto_fijo_mensual_no_duplica_ni_inventa_dias_en_febrero(): void
    {
        GastoFijo::create(['id_tienda'=>1,'id_empresa'=>1,'concepto'=>'Alquiler','categoria'=>'Local','moneda'=>'USD','monto'=>100,'dia_vencimiento'=>31,'activo'=>true,'creado_por'=>$this->admin->id]);
        $g=app(GestionGastos::class); $this->assertSame(1,$g->generar(1,'2027-02',$this->admin->id)); $this->assertSame(0,$g->generar(1,'2027-02',$this->admin->id));
        $this->assertEquals('2027-02-28', GastoOperativo::firstOrFail()->fecha_vencimiento->toDateString());
        $this->assertDatabaseHas('gastos_operativos',['estado'=>'PENDIENTE','monto'=>100]);
        $this->get(route('gastos.index'))->assertOk();
    }
    public function test_gasto_pagado_y_anulacion_mantienen_saldo_bancario_y_trazabilidad(): void
    {
        $b=CuentaBancaria::create(['id_empresa'=>1,'id_tienda'=>1,'nombre'=>'Gastos','banco'=>'BDV','moneda'=>'VES','saldo'=>100,'activa'=>true,'creado_por'=>$this->admin->id]);
        $g=GastoOperativo::create(['id_empresa'=>1,'id_tienda'=>1,'concepto'=>'Publicidad','categoria'=>'Marketing','tipo'=>'VARIABLE','fecha'=>'2026-11-15','fecha_vencimiento'=>'2026-11-15','moneda'=>'VES','monto'=>30,'creado_por'=>$this->admin->id]);
        $this->post(route('gastos.pagar',$g),['origen_pago'=>'BANCO','cuenta_bancaria_id'=>$b->id])->assertSessionHasNoErrors(); $this->assertEquals(70,$b->fresh()->saldo);
        $this->post(route('gastos.pagar',$g),['origen_pago'=>'BANCO','cuenta_bancaria_id'=>$b->id])->assertSessionHasErrors('gasto');
        $this->post(route('gastos.cancelar',$g))->assertSessionHasNoErrors(); $this->assertEquals(100,$b->fresh()->saldo);
        $this->assertDatabaseHas('gastos_operativos',['id'=>$g->id,'estado'=>'ANULADO']); $this->assertDatabaseCount('movimientos_bancarios',2);
    }
    public function test_marketing_usa_consentimiento_y_revocacion_y_no_envia_mensajes(): void
    {
        $this->get(route('marketing.index'))->assertOk();
        $this->put(route('marketing.clientes.update',1),['estado'=>'INTERESADO','etiquetas'=>'Ropa, mayorista','consentimiento'=>1,'proximo_contacto'=>'2026-11-16T10:00'])->assertSessionHasNoErrors();
        $this->post(route('marketing.seguimientos.store',1),['canal'=>'WHATSAPP','nota'=>'Autorización obtenida en tienda.'])->assertSessionHasNoErrors();
        $this->get(route('marketing.clientes.show',1))->assertOk()->assertSee('Autorización obtenida');
        $c=CampanaMarketing::create(['id_tienda'=>1,'nombre'=>'Campaña ropa','canal'=>'WHATSAPP','estado_cliente'=>'INTERESADO','etiqueta'=>'ropa','mensaje'=>'Hola {nombre}','creado_por'=>$this->admin->id]);
        $this->get(route('marketing.campanas.show',$c))->assertOk();
        $this->post(route('marketing.campanas.preparar',$c))->assertSessionHasNoErrors(); $this->assertDatabaseCount('destinatarios_campana',1);
        $this->post(route('marketing.campanas.preparar',$c))->assertSessionHasErrors('campana');
        $exportacion=$this->get(route('marketing.campanas.exportar',$c))->assertOk();
        $this->assertStringContainsString('584141234567',$exportacion->streamedContent());
        PerfilClienteCrm::where('id_cliente',1)->update(['consentimiento'=>false]);
        $respuesta=$this->get(route('marketing.campanas.exportar',$c))->assertOk();
        $this->assertStringNotContainsString('584141234567',$respuesta->streamedContent());
    }
    public function test_permisos_y_sucursal_impiden_ver_o_modificar_datos_ajenos(): void
    {
        $c=CampanaMarketing::create(['id_tienda'=>2,'nombre'=>'AJENA','canal'=>'EMAIL','mensaje'=>'Mensaje','creado_por'=>$this->admin->id]);
        $this->get(route('marketing.campanas.show',$c))->assertNotFound(); $this->post(route('marketing.campanas.preparar',$c))->assertNotFound();
        $this->admin->syncRoles([]); $this->admin->forceFill(['permisos_operativos'=>['marketing'=>['ver']]])->save(); $this->actingAs($this->admin->fresh());
        $this->get(route('marketing.index'))->assertOk(); $this->get(route('gastos.index'))->assertForbidden();
        $this->post(route('marketing.seguimientos.store',1),['canal'=>'EMAIL','nota'=>'No autorizado'])->assertForbidden();
    }

    public function test_abono_con_igtf_cobra_el_extra_sin_reducir_de_mas_el_saldo_y_puede_reversarse(): void
    {
        $this->igtf();
        $b=CuentaBancaria::create(['id_tienda'=>1,'id_empresa'=>1,'nombre'=>'Abonos','banco'=>'BDV','moneda'=>'VES','activa'=>true,'creado_por'=>$this->admin->id]);
        Metodos_PagosModel::find(2)->update(['cuenta_bancaria_id'=>$b->id]);
        $cuenta=app(GestionCartera::class)->crearCuentaCobrar(['id_empresa'=>1,'id_tienda'=>1,'id_cliente'=>1,'numero_documento'=>'CRED-1','fecha_emision'=>'2026-11-15','fecha_vencimiento'=>'2026-12-15','moneda'=>'VES','monto_original'=>100,'creado_por'=>$this->admin->id]);
        $p=app(GestionCartera::class)->registrarAbono($cuenta,['monto'=>40,'fecha'=>now(),'id_metodo'=>2,'clave_idempotencia'=>(string)Str::uuid(),'creado_por'=>$this->admin->id]);
        $this->assertEquals(60,$cuenta->fresh()->saldo); $this->assertEquals(41.2,$b->fresh()->saldo); $this->assertEquals(1.2,$p->igtf_monto);
        app(GestionCartera::class)->reversar($p,$this->admin->id); $this->assertEquals(0,$b->fresh()->saldo); $this->assertEquals(100,$cuenta->fresh()->saldo);
    }

    public function test_gasto_en_caja_chica_y_resultado_operativo_no_duplican_el_egreso(): void
    {
        $c=CajaChica::create(['id_tienda'=>1,'id_empresa'=>1,'nombre'=>'Gastos menores','moneda'=>'VES','saldo_actual'=>50,'limite_egreso'=>30,'activa'=>true,'creado_por'=>$this->admin->id]);
        $g=GastoOperativo::create(['id_empresa'=>1,'id_tienda'=>1,'concepto'=>'Papelería','categoria'=>'Oficina','tipo'=>'VARIABLE','fecha'=>'2026-11-15','fecha_vencimiento'=>'2026-11-15','moneda'=>'VES','monto'=>20,'creado_por'=>$this->admin->id]);
        $this->post(route('gastos.pagar',$g),['origen_pago'=>'CAJA_CHICA','caja_chica_id'=>$c->id])->assertSessionHasNoErrors(); $this->assertEquals(30,$c->fresh()->saldo_actual);
        $this->assertDatabaseCount('movimientos_caja_chica',1);
        $this->producto(1); $this->postJson(route('cajas.abrir'),['id_caja'=>1])->assertCreated();
        $this->post(route('punto.store'),$this->venta([['id_articulo'=>1,'cantidad'=>1]],[['id_metodo'=>1,'cantidad'=>100]],100))->assertSessionHasNoErrors()->assertRedirect(route('punto.index'));
        $res=app(ReporteRentabilidad::class)->generar(1,now()->startOfDay(),now()->addDay());
        $this->assertEquals(60,$res['resumen']->first()['resultado_operativo']);
        $this->post(route('gastos.cancelar',$g))->assertSessionHasNoErrors(); $this->assertEquals(50,$c->fresh()->saldo_actual);
        $this->assertDatabaseCount('movimientos_caja_chica',2);
    }

    public function test_formulario_compuesto_persiste_receta_y_rechaza_composicion_ajena(): void
    {
        $this->producto(1);
        $datos=['tipo_articulo'=>'COMPUESTO','nombre_articulo'=>'Kit nuevo','descripcion_articulo'=>'Kit con piezas','id_categoria'=>1,'id_unidad'=>1,'id_iva'=>1,'precio'=>200,'precio_compra'=>0,'precio_mayor'=>null,'activo'=>1,'componentes'=>[['id_articulo'=>1,'cantidad'=>2]]];
        $this->post(route('articulos.store'),$datos)->assertRedirect()->assertSessionHasNoErrors();
        $kit=ArticulosModel::where('tipo_articulo','COMPUESTO')->firstOrFail();
        $this->assertDatabaseHas('componentes_productos',['id_compuesto'=>$kit->getKey(),'id_componente'=>1,'cantidad'=>2]);
        $this->get(route('articulos.edit',$kit->getKey()))->assertOk()->assertSee('Componentes del kit');
        $this->get(route('articulos.index'))->assertOk()->assertSee('KIT NUEVO');
        $this->post(route('articulos.store'),[...$datos,'componentes'=>[['id_articulo'=>999,'cantidad'=>1]]])->assertNotFound();
    }

    public function test_kit_rechaza_cambio_de_receta_con_pedido_pendiente_y_tipos_invalidos(): void
    {
        $this->producto(1); $kit=$this->producto(3,'COMPUESTO'); $gestion=app(ProductosCompuestos::class);
        $gestion->guardar($kit,[['id_articulo'=>1,'cantidad'=>1]]);
        $p=PedidoWeb::create(['id_tienda'=>1,'id_empresa'=>1,'id_almacen'=>1,'codigo'=>'PEND-1','token_publico'=>(string)Str::uuid(),'estado'=>'PENDIENTE','cliente_nombre'=>'Ana','cliente_telefono'=>'04141234567','tipo_entrega'=>'RETIRO','id_metodo_pago'=>1,'metodo_pago_nombre'=>'Efectivo','moneda'=>'VES','subtotal'=>100,'total'=>100,'reserva_vence_en'=>now()->addHour()]);
        $p->detalles()->create(['id_articulo'=>3,'nombre'=>'Kit','cantidad'=>1,'precio_unitario'=>100,'subtotal'=>100]);
        $gestion->guardar($kit,[['id_articulo'=>1,'cantidad'=>1]]);
        try { $gestion->guardar($kit,[['id_articulo'=>1,'cantidad'=>2]]); $this->fail('La receta pendiente cambió.'); } catch(\Illuminate\Validation\ValidationException $e) { $this->assertArrayHasKey('componentes',$e->errors()); }
        try { ArticulosModel::find(1)->update(['tipo_articulo'=>'SERVICIO']); $this->fail('Una pieza se convirtió en servicio.'); } catch(\Illuminate\Validation\ValidationException $e) { $this->assertArrayHasKey('tipo_articulo',$e->errors()); }
    }
}
