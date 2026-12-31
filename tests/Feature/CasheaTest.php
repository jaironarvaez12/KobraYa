<?php

namespace Tests\Feature;

use App\Models\{CuentaBancaria, IntegracionCashea, OperacionCashea, User};
use App\Services\Cashea\ConectorCashea;
use App\Services\CrearEmpresaInicial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Tests\TestCase;

class CasheaTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() === 'sqlite') DB::getPdo()->sqliteCreateFunction('CONCAT', fn (...$partes) => implode('', $partes));
        $this->admin = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        $this->crearEmpresa($this->admin);
        $this->admin = $this->admin->fresh();
        $this->actingAs($this->admin)->withSession(['empresa_actual' => 1, 'tienda_actual' => 1]);
        Http::preventStrayRequests();
    }

    private function crearEmpresa(User $usuario)
    {
        return app(CrearEmpresaInicial::class)->ejecutar($usuario, ['nombre_empresa' => 'Negocio '.$usuario->id,
            'razon_social' => 'Negocio', 'rif' => 'J-12345678-'.$usuario->id, 'direccion' => 'Caracas',
            'ciudad' => 'Caracas', 'estado' => 'Distrito Capital', 'telefono' => '04141234567']);
    }

    private function configuracion(string $ambiente = 'PRUEBAS', string $key = 'secreto-de-prueba'): array
    {
        return ['ambiente' => $ambiente, 'afiliacion_confirmada' => true, 'comercio_id' => 'comercio-1',
            'sucursal_id' => 'sucursal-1', 'punto_venta_id' => 'caja-1', 'api_key' => $key, 'cuenta_liquidacion_id' => null];
    }

    private function simular(array $cambios = []): OperacionCashea
    {
        $this->post(route('cashea.simular'), $cambios + ['clave_idempotencia' => (string) Str::uuid(), 'monto_total' => '100.00', 'monto_inicial' => '40.00'])
            ->assertSessionHasNoErrors()->assertRedirect(route('cashea.index'));
        return OperacionCashea::latest('id')->firstOrFail();
    }

    public function test_pantalla_indica_que_no_esta_conectado_y_no_crea_metodos_de_pago(): void
    {
        $metodos = DB::table('metodos_pagos')->count();
        $this->get(route('cashea.index'))->assertOk()->assertSee('Pendiente de conexión')->assertSee('Simulador interno');
        $this->get(route('cashea.index', ['ambiente' => 'PRODUCCION']))->assertOk()->assertSee('Datos de producción')->assertDontSee('Crear simulación');
        $this->assertDatabaseCount('integraciones_cashea', 0);
        $this->assertDatabaseCount('metodos_pagos', $metodos);
        Http::assertNothingSent();
    }

    public function test_credenciales_cifradas_ocultas_y_separadas_por_ambiente(): void
    {
        $this->put(route('cashea.update'), $this->configuracion())->assertSessionHasNoErrors();
        $this->put(route('cashea.update'), $this->configuracion('PRODUCCION', 'secreto-produccion'))->assertSessionHasNoErrors();
        $prueba = IntegracionCashea::where('ambiente', 'PRUEBAS')->firstOrFail();
        $this->assertNotSame('secreto-de-prueba', DB::table('integraciones_cashea')->where('id', $prueba->id)->value('api_key'));
        $this->assertSame('secreto-de-prueba', $prueba->api_key);
        $this->assertArrayNotHasKey('api_key', $prueba->toArray());
        $this->get(route('cashea.index'))->assertOk()->assertDontSee('secreto-de-prueba')->assertDontSee('secreto-produccion');
        $this->put(route('cashea.update'), $this->configuracion('PRUEBAS', ''))->assertSessionHasNoErrors();
        $this->assertSame('secreto-de-prueba', $prueba->fresh()->api_key);
        $this->put(route('cashea.update'), $this->configuracion('PRUEBAS', '') + ['eliminar_credencial' => true])->assertSessionHasNoErrors();
        $this->assertNull($prueba->fresh()->api_key);
        $this->assertSame('secreto-produccion', IntegracionCashea::where('ambiente', 'PRODUCCION')->firstOrFail()->api_key);
        Http::assertNothingSent();
    }

    public function test_error_de_validacion_no_guarda_la_clave_en_datos_anteriores(): void
    {
        $datos = $this->configuracion(); $datos['punto_venta_id'] = str_repeat('x', 151);
        $this->from(route('cashea.index'))->put(route('cashea.update'), $datos)->assertSessionHasErrors('punto_venta_id')->assertSessionMissing('_old_input.api_key');
        $this->assertDatabaseCount('integraciones_cashea', 0);
    }

    public function test_simulacion_conserva_importes_tasa_historica_y_no_mueve_dinero(): void
    {
        $cuenta = CuentaBancaria::create(['id_tienda' => 1, 'id_empresa' => 1, 'nombre' => 'Liquidaciones', 'banco' => 'BDV', 'moneda' => 'USD', 'saldo' => 125, 'creado_por' => $this->admin->id]);
        DB::table('tasas_bcv')->insert(['fecha_valor' => now('America/Caracas')->toDateString(), 'bs_por_usd' => 900, 'verificada_en' => now(), 'fuente' => 'https://www.bcv.org.ve/']);
        $op = $this->simular(['ambiente' => 'PRODUCCION']);
        $this->assertTrue($op->simulada); $this->assertSame('PRUEBAS', $op->ambiente);
        $this->assertEquals(60, $op->monto_financiado); $this->assertEquals(900, $op->tasa_bcv);
        $this->assertSame(10000, $op->snapshot['total_centavos']);
        DB::table('tasas_bcv')->update(['bs_por_usd' => 950]);
        $this->assertEquals(900, $op->fresh()->tasa_bcv);
        $this->patch(route('cashea.resolver', $op->id), ['estado' => 'APROBADA', 'version' => 1])->assertSessionHasNoErrors();
        $this->assertSame('APROBADA', $op->fresh()->estado);
        $this->assertEquals(125, $cuenta->fresh()->saldo);
        foreach (['punto_venta', 'facturas', 'movimientos_bancarios', 'cuentas_cobrar', 'historial_cajas', 'stock_almacenes'] as $tabla) $this->assertDatabaseCount($tabla, 0);
        Http::assertNothingSent();
    }

    public function test_idempotencia_y_version_evitan_operaciones_repetidas(): void
    {
        $clave = (string) Str::uuid(); $op = $this->simular(['clave_idempotencia' => $clave]);
        $this->get(route('cashea.index'))->assertOk()->assertSee('SIM-000001')->assertSee('Pendiente');
        $this->simular(['clave_idempotencia' => $clave]); $this->assertDatabaseCount('operaciones_cashea', 1);
        $this->post(route('cashea.simular'), ['clave_idempotencia' => $clave, 'monto_total' => 200, 'monto_inicial' => 40])->assertSessionHasErrors('monto_total');
        $this->patch(route('cashea.resolver', $op->id), ['estado' => 'RECHAZADA', 'version' => 1])->assertSessionHasNoErrors();
        $this->patch(route('cashea.resolver', $op->id), ['estado' => 'APROBADA', 'version' => 1])->assertSessionHasErrors('estado');
        $this->assertSame('RECHAZADA', $op->fresh()->estado); $this->assertSame(2, $op->fresh()->version);
    }

    public function test_rechaza_importes_invalidos_y_aprobacion_manual_de_operacion_real(): void
    {
        $this->postJson(route('cashea.simular'), ['clave_idempotencia' => (string) Str::uuid(), 'monto_total' => 100, 'monto_inicial' => 101])->assertUnprocessable();
        $this->postJson(route('cashea.simular'), ['clave_idempotencia' => (string) Str::uuid(), 'monto_total' => '1.123', 'monto_inicial' => 0])->assertUnprocessable();
        $this->postJson(route('cashea.simular'), ['clave_idempotencia' => (string) Str::uuid(), 'monto_total' => -1, 'monto_inicial' => 0])->assertUnprocessable();
        $op = $this->simular(); $op->update(['simulada' => false, 'ambiente' => 'PRODUCCION']);
        $this->patchJson(route('cashea.resolver', $op->id), ['estado' => 'APROBADA', 'version' => 1])->assertUnprocessable();
        $this->assertSame('PENDIENTE', $op->fresh()->estado);
    }

    public function test_otra_empresa_no_puede_ver_operacion_credenciales_ni_usar_cuenta_ajena(): void
    {
        $this->put(route('cashea.update'), $this->configuracion())->assertSessionHasNoErrors(); $op = $this->simular();
        $cuenta = CuentaBancaria::create(['id_tienda' => 1, 'id_empresa' => 1, 'nombre' => 'Privada', 'banco' => 'BDV', 'moneda' => 'USD', 'creado_por' => $this->admin->id]);
        $otro = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']); $tienda = $this->crearEmpresa($otro);
        $this->actingAs($otro->fresh())->withSession(['empresa_actual' => $tienda->id_empresa, 'tienda_actual' => $tienda->id_tienda]);
        $this->get(route('cashea.index'))->assertOk()->assertDontSee('SIM-000001')
            ->assertDontSee('placeholder="Credencial guardada"', false)
            ->assertSee('placeholder="Pégala cuando Cashea te la entregue"', false);
        $this->patchJson(route('cashea.resolver', $op->id), ['estado' => 'APROBADA', 'version' => 1])->assertNotFound();
        $datos = $this->configuracion(); $datos['cuenta_liquidacion_id'] = $cuenta->id;
        $this->putJson(route('cashea.update'), $datos)->assertUnprocessable()->assertJsonValidationErrors('cuenta_liquidacion_id');
        $this->assertDatabaseCount('integraciones_cashea', 1);
    }

    public function test_empleados_no_pueden_configurar_o_simular(): void
    {
        $this->admin->syncRoles([]); $this->admin->forceFill(['permisos_operativos' => ['ventas' => ['ver', 'crear'], 'finanzas' => ['ver', 'crear']]])->save();
        $this->actingAs($this->admin->fresh());
        $this->get(route('cashea.index'))->assertForbidden();
        $this->putJson(route('cashea.update'), $this->configuracion())->assertForbidden();
        $this->postJson(route('cashea.simular'), [])->assertForbidden();
        $this->get(route('inicio'))->assertOk()->assertDontSee('href="'.route('cashea.index').'"', false);
    }

    public function test_adaptador_real_rechaza_solicitudes_y_notificaciones_sin_enviar_http(): void
    {
        $conector = app(ConectorCashea::class);
        $integracion = new IntegracionCashea(['ambiente' => 'PRODUCCION', 'api_key' => 'secreto']); $op = new OperacionCashea();
        foreach (['crear', 'consultar', 'cancelar', 'validarNotificacion'] as $metodo) {
            try {
                $metodo === 'validarNotificacion' ? $conector->$metodo($integracion, '{}', []) : $conector->$metodo($integracion, $op);
                $this->fail('El adaptador pendiente no debe aceptar operaciones externas.');
            } catch (\LogicException $e) { $this->assertStringContainsString('deshabilitada', $e->getMessage()); }
        }
        Http::assertNothingSent();
    }
}
