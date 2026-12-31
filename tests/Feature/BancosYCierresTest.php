<?php

namespace Tests\Feature;

use App\Models\CuentaBancaria;
use App\Models\Historial_CajasModel;
use App\Models\Metodos_PagosModel;
use App\Models\MovimientoBancario;
use App\Models\Punto_Venta_Detalles_PagosModel;
use App\Models\User;
use App\Services\CrearEmpresaInicial;
use App\Services\GestionBancos;
use App\Services\GestionCartera;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BancosYCierresTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\SimulaIdsManualesMysql;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-12 16:00:00', 'UTC'));
        $this->admin = $this->empresa('Empresa principal');
        $this->actingAs($this->admin)->withSession(['empresa_actual' => 1, 'tienda_actual' => 1]);
        DB::table('clientes')->insert(['id_cliente' => 1, 'id_tienda' => 1, 'nombre_cliente' => 'Cliente uno',
            'correo' => 'cliente@test.test', 'telefono' => '1', 'direccion' => 'Caracas', 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        foreach ([1 => ['EFECTIVO', 'EFECTIVO'], 2 => ['PAGO MÓVIL', 'PAGO_MOVIL']] as $id => [$nombre, $tipo]) {
            Metodos_PagosModel::create(['id_metodo' => $id, 'id_tienda' => 1, 'nombre_metodo' => $nombre,
                'datos_configurados' => ['tipo' => $tipo], 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        }
    }

    public function test_apertura_retiro_transferencia_y_reverso_actualizan_saldos_sin_duplicarse(): void
    {
        $clave = (string) Str::uuid();
        $datos = ['nombre' => 'Venezuela', 'banco' => 'BDV', 'moneda' => 'VES', 'saldo_inicial' => 100, 'clave_idempotencia' => $clave];
        $this->post(route('bancos.store'), $datos)->assertRedirect()->assertSessionHasNoErrors();
        $a = CuentaBancaria::firstOrFail();
        $this->assertEquals(100, $a->saldo);
        $this->post(route('bancos.store'), $datos)->assertSessionHasErrors('nombre');
        $this->assertDatabaseCount('cuentas_bancarias', 1);
        $b = $this->banco('Otra cuenta');
        $transferencia = ['destino_id' => $b->id, 'monto' => 35, 'descripcion' => 'Distribución de fondos', 'clave_idempotencia' => (string) Str::uuid()];
        $this->post(route('bancos.transferencias.store', $a), $transferencia)->assertSessionHasNoErrors();
        $this->assertEquals(65, $a->fresh()->saldo);
        $this->assertEquals(35, $b->fresh()->saldo);
        $this->post(route('bancos.transferencias.store', $a), $transferencia)->assertSessionHasErrors('monto');
        $this->post(route('bancos.movimientos.store', $a), ['tipo' => 'RETIRO', 'monto' => 99, 'descripcion' => 'Retiro excesivo', 'clave_idempotencia' => (string) Str::uuid()])->assertSessionHasErrors('monto');
        $this->assertEquals(65, $a->fresh()->saldo);
        $salida = MovimientoBancario::where('tipo', 'TRANSFERENCIA')->where('direccion', 'SALIDA')->firstOrFail();
        $this->post(route('bancos.movimientos.reversar', $salida), ['motivo' => 'Transferencia corregida'])->assertSessionHasNoErrors();
        $this->assertEquals(100, $a->fresh()->saldo);
        $this->assertEquals(0, $b->fresh()->saldo);
        $this->post(route('bancos.movimientos.reversar', $salida), ['motivo' => 'Doble clic'])->assertSessionHasErrors('movimiento');
        $this->assertDatabaseCount('movimientos_bancarios', 5);
        $this->get(route('bancos.index'))->assertOk()->assertSee('Venezuela');
        $this->get(route('bancos.show', $a))->assertOk()->assertSee('Transferencia corregida');
    }

    public function test_transferencia_entre_monedas_exige_monto_real_y_falla_atomicamente(): void
    {
        $a = $this->banco('Bolívares', saldo: 100);
        $b = $this->banco('Dólares', 'USD');
        $datos = ['destino_id' => $b->id, 'monto' => 40, 'descripcion' => 'Cambio real', 'clave_idempotencia' => (string) Str::uuid()];
        $this->post(route('bancos.transferencias.store', $a), $datos)->assertSessionHasErrors('monto_destino');
        $this->assertEquals(100, $a->fresh()->saldo);
        $this->post(route('bancos.transferencias.store', $a), [...$datos, 'monto_destino' => .1])->assertSessionHasNoErrors();
        $this->assertEquals(60, $a->fresh()->saldo);
        $this->assertEquals(.1, $b->fresh()->saldo);
    }

    public function test_cobros_usan_cuenta_y_tasa_historica_y_facturar_la_venta_no_duplica_el_ingreso(): void
    {
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        $a = $this->banco('USD', 'USD');
        Metodos_PagosModel::findOrFail(2)->update(['cuenta_bancaria_id' => $a->id]);
        $this->venta(1, 400, 'VES');
        DB::table('punto_venta')->where('id_venta', 1)->update(['bcv_bs_por_usd' => 400]);
        $pago = Punto_Venta_Detalles_PagosModel::create(['id_venta_detalles_pagos' => 1, 'id_venta' => 1, 'id_metodo' => 2,
            'cantidad' => 400, 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        $this->assertEquals(1, $a->fresh()->saldo);
        $this->assertDatabaseHas('punto_venta_detalles_pagos', ['id_venta_detalles_pagos' => 1, 'tipo_cobro' => 'BANCO', 'cuenta_bancaria_id' => $a->id]);
        DB::table('facturas')->insert(['id_factura' => 1, 'id_tienda' => 1, 'codigo_factura' => 'F1', 'origen' => '1', 'tipo' => 'VENT', 'fecha_creacion' => now(), 'creado_por' => $this->admin->id, 'moneda_operacion' => 'VES', 'total' => 400]);
        \App\Models\Facturas_Detalles_PagosModel::create(['id_factura_detalles_pagos' => 1, 'id_factura' => 1, 'id_metodo' => 2, 'cantidad' => 400, 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        $this->assertEquals(1, $a->fresh()->saldo);
        $this->assertDatabaseCount('movimientos_bancarios', 1);
        Metodos_PagosModel::findOrFail(2)->update(['cuenta_bancaria_id' => $this->banco('Nueva')->id]);
        app(GestionBancos::class)->reversarOrigen(1, 'VENTA_PAGO', $pago->getKey(), $this->admin->id);
        $this->assertEquals(0, $a->fresh()->saldo);
    }

    public function test_abonos_y_pagos_de_cartera_afectan_banco_y_el_reverso_conserva_trazabilidad(): void
    {
        $a = $this->banco('Operación', saldo: 100);
        Metodos_PagosModel::findOrFail(2)->update(['cuenta_bancaria_id' => $a->id]);
        $cartera = app(GestionCartera::class);
        $cuenta = $cartera->crearCuentaCobrar(['id_empresa' => 1, 'id_tienda' => 1, 'id_cliente' => 1,
            'numero_documento' => 'CRED-1', 'fecha_emision' => now()->toDateString(), 'fecha_vencimiento' => now()->addDays(10)->toDateString(),
            'moneda' => 'VES', 'monto_original' => 50, 'creado_por' => $this->admin->id]);
        $abono = $cartera->registrarAbono($cuenta, ['monto' => 20, 'fecha' => now(), 'id_metodo' => 2, 'clave_idempotencia' => (string) Str::uuid(), 'creado_por' => $this->admin->id]);
        $this->assertEquals(120, $a->fresh()->saldo);
        $cartera->reversar($abono, $this->admin->id);
        $this->assertEquals(100, $a->fresh()->saldo);
        $this->assertEquals(50, $cuenta->fresh()->saldo);
    }

    public function test_pagos_con_id_manual_como_mysql_registran_su_origen_bancario_correcto(): void
    {
        $this->conIdsManualesMysql(function () {
            $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
            $a = $this->banco('Cuenta de cobro', 'VES');
            Metodos_PagosModel::findOrFail(2)->update(['cuenta_bancaria_id' => $a->id]);
            $this->venta(1, 100);
            $pago = Punto_Venta_Detalles_PagosModel::create(['id_venta_detalles_pagos' => 7, 'id_venta' => 1, 'id_metodo' => 2,
                'cantidad' => 100, 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
            $this->assertSame(7, $pago->getKey());
            $this->assertDatabaseHas('movimientos_bancarios', ['origen_tipo' => 'VENTA_PAGO', 'origen_id' => 7, 'monto' => 100]);
            DB::table('facturas')->insert(['id_factura' => 1, 'id_tienda' => 1, 'codigo_factura' => 'F-DIRECTA', 'origen' => '0',
                'tipo' => 'VENT', 'total' => 40, 'moneda_operacion' => 'VES', 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
            $pagoFactura = \App\Models\Facturas_Detalles_PagosModel::create(['id_factura_detalles_pagos' => 9, 'id_factura' => 1,
                'id_metodo' => 2, 'cantidad' => 40, 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
            $this->assertSame(9, $pagoFactura->getKey());
            $this->assertDatabaseHas('movimientos_bancarios', ['origen_tipo' => 'FACTURA_PAGO', 'origen_id' => 9, 'monto' => 40]);
            $this->assertEquals(140, $a->fresh()->saldo);
            $this->assertDatabaseCount('movimientos_bancarios', 2);
        });
    }

    public function test_cierre_usa_cobros_reales_fondo_y_cambio_no_los_totales_del_navegador(): void
    {
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1, 'dinero_remanente' => 20])->assertCreated();
        $this->venta(1, 100);
        DB::table('punto_venta')->where('id_venta', 1)->update(['cambio' => 10]);
        foreach ([1 => [1, 70], 2 => [2, 40]] as $id => [$metodo, $monto]) {
            Punto_Venta_Detalles_PagosModel::create(['id_venta_detalles_pagos' => $id, 'id_venta' => 1, 'id_metodo' => $metodo, 'cantidad' => $monto, 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        }
        $this->getJson(route('cajas.totales', 1))->assertOk()->assertJsonPath('monedas.0.efectivo_teorico', 80);
        $datos = ['id_historial_caja' => 1, 'efectivo_recuento' => 75, 'efectivo_remanente' => 20,
            'efectivo_teorico' => 75, 'diferencia' => 0, 'total_ventas' => 999];
        $this->postJson(route('cajas.cerrar'), $datos)->assertUnprocessable()->assertJsonValidationErrors('observaciones_cierre');
        $this->postJson(route('cajas.cerrar'), [...$datos, 'observaciones_cierre' => 'Faltante detectado en el conteo'])->assertOk()->assertJsonPath('requiere_revision', true);
        $cierre = Historial_CajasModel::findOrFail(1);
        $this->assertEquals(-5, $cierre->diferencia);
        $this->assertEquals(100, $cierre->total_ventas);
        $this->assertEquals(55, $cierre->efectivo_retirado);
        $this->get(route('inicio'))->assertOk()->assertSee('cierre con diferencias');
        $this->get(route('cierres-caja.index'))->assertOk()->assertSee('Faltante');
        $this->get(route('cierres-caja.show', 1))->assertOk()->assertSee('Faltante detectado');
        $this->post(route('cierres-caja.revisar', 1), ['nota_revision' => 'Revisado con el cajero'])->assertSessionHasNoErrors();
        $this->assertEquals(-5, $cierre->fresh()->diferencia);
        $this->assertEquals('REVISADA', $cierre->fresh()->revision_cierre);
        $this->get(route('inicio'))->assertOk()->assertDontSee('cierre con diferencias');
        $this->postJson(route('cajas.cerrar'), $datos)->assertUnprocessable();
    }

    public function test_cierres_separan_monedas_y_conservan_la_clasificacion_del_pago(): void
    {
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        foreach ([1 => ['VES', 50], 2 => ['USD', 5]] as $id => [$moneda, $total]) {
            $this->venta($id, $total, $moneda);
            Punto_Venta_Detalles_PagosModel::create(['id_venta_detalles_pagos' => $id, 'id_venta' => $id, 'id_metodo' => 1, 'cantidad' => $total, 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        }
        Metodos_PagosModel::findOrFail(1)->update(['nombre_metodo' => 'Transferencia', 'datos_configurados' => ['tipo' => 'TRANSFERENCIA']]);
        $this->postJson(route('cajas.cerrar'), ['id_historial_caja' => 1, 'efectivo_recuento' => 55])->assertUnprocessable();
        $this->postJson(route('cajas.cerrar'), ['id_historial_caja' => 1, 'recuentos' => [
            ['moneda' => 'VES', 'efectivo_recuento' => 50, 'efectivo_remanente' => 10],
            ['moneda' => 'USD', 'efectivo_recuento' => 5, 'efectivo_remanente' => 0],
        ]])->assertOk()->assertJsonPath('requiere_revision', false);
        $this->assertCount(2, Historial_CajasModel::findOrFail(1)->resumen_cierre);
        $apertura = $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        $this->getJson(route('cajas.totales', $apertura->json('id_historial_caja')))->assertOk()->assertJsonPath('monedas.0.fondo_inicial', 10);
    }

    public function test_bancos_y_cierres_respetan_empresa_permisos_y_no_exponen_cuentas_a_cajeros(): void
    {
        $a = $this->banco('Cuenta confidencial');
        $otro = $this->empresa('Otra empresa');
        $ajena = CuentaBancaria::create(['nombre' => 'Cuenta ajena', 'banco' => 'Otro banco', 'id_empresa' => 2, 'id_tienda' => 2, 'moneda' => 'VES', 'creado_por' => $otro->id]);
        $this->get(route('bancos.index'))->assertOk()->assertDontSee('Cuenta ajena');
        $this->get(route('bancos.show', $ajena))->assertNotFound();
        $this->post(route('bancos.transferencias.store', $a), ['destino_id' => $ajena->id, 'monto' => 1, 'descripcion' => 'Ajena', 'clave_idempotencia' => (string) Str::uuid()])->assertNotFound();
        $this->put(route('metodos_pagos.update', 2), ['nombre_metodo' => 'Pago móvil', 'cuenta_bancaria_id' => $ajena->id])->assertNotFound();
        $this->admin->syncRoles([]);
        $this->admin->forceFill(['permisos_operativos' => ['ventas' => ['ver', 'crear', 'editar']]])->save();
        $this->actingAs($this->admin->fresh());
        $this->get(route('bancos.index'))->assertForbidden();
        $this->get(route('bancos.show', $a))->assertForbidden();
        $this->get(route('cierres-caja.index'))->assertForbidden();
        $this->admin->forceFill(['permisos_operativos' => ['finanzas' => ['ver']]])->save();
        $this->actingAs($this->admin->fresh());
        $this->get(route('bancos.index'))->assertOk();
        $this->post(route('bancos.movimientos.store', $a), ['tipo' => 'INGRESO', 'monto' => 1, 'descripcion' => 'No autorizado', 'clave_idempotencia' => (string) Str::uuid()])->assertForbidden();
    }

    public function test_pago_a_proveedor_se_resta_del_banco_y_falta_de_saldo_revierte_toda_la_operacion(): void
    {
        $banco = $this->banco('Pagos a proveedores', saldo: 100);
        Metodos_PagosModel::findOrFail(2)->update(['cuenta_bancaria_id' => $banco->id]);
        DB::table('proveedores')->insert(['id_proveedor' => 1, 'id_tienda' => 1, 'nombre_proveedor' => 'Proveedor uno',
            'correo' => 'proveedor@test.test', 'telefono' => '1', 'direccion' => 'Caracas', 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        $cuenta = app(GestionCartera::class)->crearCuentaPagar(['id_empresa' => 1, 'id_tienda' => 1, 'id_proveedor' => 1,
            'numero_documento' => 'PROV-1', 'fecha_emision' => now()->toDateString(), 'fecha_vencimiento' => now()->addDays(10)->toDateString(),
            'moneda' => 'VES', 'monto_original' => 150, 'creado_por' => $this->admin->id]);
        $datos = ['monto' => 130, 'fecha' => now()->toDateTimeString(), 'id_metodo' => 2, 'clave_idempotencia' => (string) Str::uuid()];
        $this->postJson(route('cartera.pagar.abonos.store', $cuenta), $datos)->assertUnprocessable()->assertJsonValidationErrors('monto');
        $this->assertEquals(150, $cuenta->fresh()->saldo);
        $this->assertEquals(100, $banco->fresh()->saldo);
        $this->assertDatabaseCount('movimientos_bancarios', 1);
        $this->post(route('cartera.pagar.abonos.store', $cuenta), [...$datos, 'monto' => 30])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(120, $cuenta->fresh()->saldo);
        $this->assertEquals(70, $banco->fresh()->saldo);
    }

    public function test_conversion_de_abono_utiliza_la_tasa_de_su_fecha_y_conserva_el_importe_bancario(): void
    {
        $banco = $this->banco('Cobros en dólares', 'USD');
        Metodos_PagosModel::findOrFail(2)->update(['cuenta_bancaria_id' => $banco->id]);
        foreach (['2026-11-01' => 400, '2026-11-12' => 800] as $fecha => $valor) {
            DB::table('tasas_bcv')->insert(['fecha_valor' => $fecha, 'bs_por_usd' => $valor, 'verificada_en' => now(), 'fuente' => \App\Services\TasaBcv::FUENTE]);
        }
        $cuenta = app(GestionCartera::class)->crearCuentaCobrar(['id_empresa' => 1, 'id_tienda' => 1, 'id_cliente' => 1,
            'numero_documento' => 'CRED-BCV', 'fecha_emision' => '2026-11-01', 'fecha_vencimiento' => '2026-11-30',
            'moneda' => 'VES', 'monto_original' => 800, 'creado_por' => $this->admin->id]);
        $this->post(route('cartera.cobrar.abonos.store', $cuenta), ['monto' => 400, 'fecha' => '2026-11-01T10:30', 'id_metodo' => 2,
            'clave_idempotencia' => (string) Str::uuid()])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(1, $banco->fresh()->saldo);
        $this->assertDatabaseHas('movimientos_bancarios', ['monto' => 1, 'monto_origen' => 400, 'moneda_origen' => 'VES', 'tasa_aplicada' => .0025]);
        $this->assertDatabaseHas('movimientos_cartera', ['tipo' => 'ABONO', 'fecha' => '2026-11-01 14:30:00']);
    }

    private function empresa(string $nombre): User
    {
        $usuario = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        app(CrearEmpresaInicial::class)->ejecutar($usuario, ['nombre_empresa' => $nombre, 'razon_social' => $nombre,
            'rif' => 'J-12345678-9', 'direccion' => 'Caracas', 'ciudad' => 'Caracas', 'estado' => 'DC', 'telefono' => '04141234567']);
        return $usuario->fresh();
    }

    public function test_cuenta_en_espera_de_otro_cajero_y_dia_bloquea_cierre_hasta_cancelarla(): void
    {
        $otro = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $cuenta = \App\Models\VentaEnEspera::create(['id_empresa' => 1, 'id_tienda' => 1, 'id_cliente' => 1,
            'id_almacen' => 1, 'nombre' => 'Cuenta pendiente de Ana', 'articulos' => [], 'totales' => ['total' => 0],
            'estado' => 'PENDIENTE', 'creado_por' => $otro->id]);
        // created_at no es asignable por formulario; simula la antigüedad guardada.
        $cuenta->forceFill(['created_at' => now()->subWeek()])->save();
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        $this->getJson(route('cajas.totales', 1))->assertOk()->assertJsonPath('pendientes_cierre.cuentas', 1);
        $this->postJson(route('cajas.cerrar'), ['id_historial_caja' => 1, 'efectivo_recuento' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('cuentas_abiertas');
        $this->assertDatabaseHas('historial_cajas', ['id_historial_caja' => 1, 'estatus' => 'ABIERTA']);
        $this->deleteJson(route('ventas-espera.destroy', $cuenta))->assertOk();
        $this->postJson(route('cajas.cerrar'), ['id_historial_caja' => 1, 'efectivo_recuento' => 0])->assertOk();
    }

    public function test_cuentas_resueltas_y_abiertas_de_otra_sucursal_no_bloquean_cierre(): void
    {
        $otro = $this->empresa('Otra sucursal');
        foreach (['CANCELADA', 'COMPLETADA', 'PENDIENTE'] as $estado) {
            $ajena = $estado === 'PENDIENTE';
            \App\Models\VentaEnEspera::create(['id_empresa' => $ajena ? 2 : 1, 'id_tienda' => $ajena ? 2 : 1,
                'id_cliente' => $ajena ? null : 1, 'id_almacen' => $ajena ? 2 : 1, 'nombre' => 'Cuenta '.$estado,
                'articulos' => [], 'totales' => ['total' => 0], 'estado' => $estado, 'creado_por' => $ajena ? $otro->id : $this->admin->id]);
        }
        $this->postJson(route('cajas.abrir'), ['id_caja' => 1])->assertCreated();
        $this->getJson(route('cajas.totales', 1))->assertOk()->assertJsonPath('pendientes_cierre.total', 0)->assertDontSee('Cuenta PENDIENTE');
        $this->postJson(route('cajas.cerrar'), ['id_historial_caja' => 1, 'efectivo_recuento' => 0])->assertOk();
        $this->assertDatabaseHas('ventas_en_espera', ['id_tienda' => 2, 'estado' => 'PENDIENTE']);
    }

    private function banco(string $nombre, string $moneda = 'VES', float $saldo = 0): CuentaBancaria
    {
        $cuenta = CuentaBancaria::create(['nombre' => $nombre, 'banco' => 'Banco de prueba', 'id_empresa' => 1, 'id_tienda' => 1, 'moneda' => $moneda, 'creado_por' => $this->admin->id]);
        if ($saldo > 0) app(GestionBancos::class)->manual($cuenta, ['tipo' => 'APERTURA', 'monto' => $saldo, 'descripcion' => 'Saldo inicial', 'clave_idempotencia' => (string) Str::uuid()], $this->admin->id);
        return $cuenta->fresh();
    }

    private function venta(int $id, float $total, string $moneda = 'VES'): void
    {
        DB::table('punto_venta')->insert(['id_venta' => $id, 'id_tienda' => 1, 'id_cliente' => 1, 'id_almacen' => 1,
            'id_historial_caja' => 1, 'total' => $total, 'subtotal' => $total, 'estatus' => 'CERRADO', 'moneda_operacion' => $moneda,
            'descuento' => 0, 'impuesto' => 0, 'envio' => 0, 'estado_pago' => 'PAGADO', 'total_pagado' => $total, 'por_pagar' => 0,
            'fecha_creacion' => now(), 'creado_por' => $this->admin->id, 'created_at' => now(), 'updated_at' => now()]);
    }
}
