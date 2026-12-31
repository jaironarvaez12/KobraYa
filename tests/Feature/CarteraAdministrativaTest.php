<?php

namespace Tests\Feature;

use App\Models\CuentaCobrar;
use App\Models\MovimientoCartera;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CarteraAdministrativaTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_account_applies_partial_payment_and_reversal_with_audit_trail(): void
    {
        $usuario = $this->contexto();

        $this->actingAs($usuario)->withSession($this->sesion())->post(route('cartera.cobrar.store'), [
            'id_cliente' => 1,
            'numero_documento' => 'CRED-001',
            'fecha_emision' => '2026-10-01',
            'fecha_vencimiento' => '2026-11-01',
            'moneda' => 'VES',
            'tasa_cambio' => 1,
            'monto_original' => 100,
            'descripcion' => 'Venta a crédito',
        ])->assertRedirect();

        $cuenta = CuentaCobrar::query()->firstOrFail();
        $this->assertSame('100.00', $cuenta->saldo);
        $this->assertDatabaseHas('movimientos_cartera', ['cuenta_cobrar_id' => $cuenta->id, 'tipo' => 'APERTURA']);

        $clave = (string) Str::uuid();
        $this->actingAs($usuario)->withSession($this->sesion())->post(route('cartera.cobrar.abonos.store', $cuenta), [
            'monto' => 35,
            'fecha' => '2026-10-15 10:00:00',
            'id_metodo' => 1,
            'referencia' => 'PM-100',
            'clave_idempotencia' => $clave,
        ])->assertRedirect();

        $this->assertDatabaseHas('cuentas_cobrar', ['id' => $cuenta->id, 'saldo' => 65]);
        $abono = MovimientoCartera::query()->where('tipo', 'ABONO')->firstOrFail();

        $this->actingAs($usuario)->withSession($this->sesion())
            ->post(route('cartera.movimientos.reversar', $abono))->assertRedirect();

        $this->assertDatabaseHas('cuentas_cobrar', ['id' => $cuenta->id, 'saldo' => 100]);
        $this->assertDatabaseHas('movimientos_cartera', ['movimiento_reversado_id' => $abono->id, 'tipo' => 'REVERSO']);
    }

    public function test_rejects_overpayment_duplicate_submission_and_cross_store_access(): void
    {
        $usuario = $this->contexto();
        $cuenta = CuentaCobrar::query()->create([
            'id_empresa' => 1, 'id_tienda' => 1, 'id_cliente' => 1, 'origen_tipo' => 'MANUAL',
            'numero_documento' => 'CRED-002', 'fecha_emision' => now(), 'fecha_vencimiento' => now()->addMonth(),
            'moneda' => 'VES', 'tasa_cambio' => 1, 'monto_original' => 50, 'saldo' => 50,
            'estado' => 'PENDIENTE', 'creado_por' => $usuario->id,
        ]);

        $this->actingAs($usuario)->withSession($this->sesion())->post(route('cartera.cobrar.abonos.store', $cuenta), [
            'monto' => 51, 'fecha' => now(), 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertSessionHasErrors('monto');
        $this->assertDatabaseHas('cuentas_cobrar', ['id' => $cuenta->id, 'saldo' => 50]);

        $clave = (string) Str::uuid();
        $datos = ['monto' => 10, 'fecha' => now(), 'clave_idempotencia' => $clave];
        $this->actingAs($usuario)->withSession($this->sesion())->post(route('cartera.cobrar.abonos.store', $cuenta), $datos)->assertRedirect();
        $this->actingAs($usuario)->withSession($this->sesion())->post(route('cartera.cobrar.abonos.store', $cuenta), $datos)->assertSessionHasErrors('monto');
        $this->assertSame(1, MovimientoCartera::query()->where('tipo', 'ABONO')->count());

        DB::table('tiendas')->insert($this->tienda(2, 'Otra tienda'));
        DB::table('clientes')->insert($this->cliente(2, 2, 'Cliente dos'));
        $ajena = CuentaCobrar::query()->create([
            'id_empresa' => 1, 'id_tienda' => 2, 'id_cliente' => 2, 'origen_tipo' => 'MANUAL',
            'numero_documento' => 'AJENA', 'fecha_emision' => now(), 'fecha_vencimiento' => now()->addMonth(),
            'moneda' => 'VES', 'tasa_cambio' => 1, 'monto_original' => 10, 'saldo' => 10,
            'estado' => 'PENDIENTE', 'creado_por' => $usuario->id,
        ]);
        $this->actingAs($usuario)->withSession($this->sesion())->get(route('cartera.cobrar.show', $ajena))->assertNotFound();
    }

    public function test_synchronizes_unpaid_legacy_sales_and_purchases_once_and_updates_the_source(): void
    {
        $usuario = $this->contexto();
        DB::table('punto_venta')->insert([
            'id_venta' => 1, 'id_tienda' => 1, 'id_cliente' => 1, 'id_almacen' => 1,
            'subtotal' => 100, 'descuento' => 0, 'impuesto' => 0, 'envio' => 0, 'total' => 100,
            'estado_pago' => 'PARCIAL', 'total_pagado' => 25, 'por_pagar' => 75, 'estatus' => 'CERRADO',
            'fecha_creacion' => now(), 'creado_por' => (string) $usuario->id, 'codigo_venta' => 'V-001',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('comp_pedidos')->insert([
            'id_pedido' => 1, 'id_tienda' => 1, 'id_proveedor' => 1, 'id_almacen' => 1, 'id_metodo' => 1,
            'descuento' => 0, 'impuesto' => 0, 'envio' => 0, 'total' => 80, 'cantidad_pago' => 20,
            'estado_pago' => 'PARCIAL', 'estado_recepcion' => 'PROCESADO', 'fecha' => now(),
            'fecha_creacion' => now(), 'creado_por' => (string) $usuario->id, 'codigo_compra' => 'C-001',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($usuario)->withSession($this->sesion())->post(route('cartera.sincronizar'))->assertSessionHas('success');
        $this->actingAs($usuario)->withSession($this->sesion())->post(route('cartera.sincronizar'))->assertSessionHas('success');
        $this->assertDatabaseCount('cuentas_cobrar', 1);
        $this->assertDatabaseCount('cuentas_pagar', 1);

        $cuenta = CuentaCobrar::query()->firstOrFail();
        $this->actingAs($usuario)->withSession($this->sesion())->post(route('cartera.cobrar.abonos.store', $cuenta), [
            'monto' => 75, 'fecha' => now(), 'id_metodo' => 1, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertRedirect();
        $this->assertDatabaseHas('punto_venta', ['id_venta' => 1, 'estado_pago' => 'PAGADO', 'total_pagado' => 100, 'por_pagar' => 0]);
    }

    public function test_dashboard_periods_follow_caracas_and_hide_unauthorized_modules(): void
    {
        $usuario = $this->contexto();
        $ahora = now('UTC')->addDay()->setTime(4, 30);
        $this->travelTo($ahora);
        foreach ([1 => [120, $ahora->copy()->subMinutes(15)], 2 => [80, $ahora->copy()->subMinutes(45)]] as $id => [$total, $fecha]) {
            DB::table('punto_venta')->insert([
                'id_venta' => $id, 'id_tienda' => 1, 'id_cliente' => 1, 'id_almacen' => 1,
                'subtotal' => $total, 'descuento' => 0, 'impuesto' => 0, 'envio' => 0, 'total' => $total,
                'estado_pago' => 'PAGADO', 'total_pagado' => $total, 'por_pagar' => 0, 'estatus' => 'CERRADO',
                'fecha_creacion' => $fecha, 'creado_por' => (string) $usuario->id, 'codigo_venta' => 'V-00'.$id,
                'created_at' => $fecha, 'updated_at' => $fecha,
            ]);
        }

        $this->actingAs($usuario)->withSession($this->sesion())->get(route('inicio'))
            ->assertOk()
            ->assertSee('Tu negocio de un vistazo')
            ->assertSeeInOrder(['Nueva venta', 'Resumen de la operación', 'Actividad reciente'])
            ->assertViewHas('indicadores', fn ($indicadores) => (float) $indicadores[0]['valor'] === 120.0);
        $this->get(route('inicio', ['periodo' => 7]))
            ->assertOk()
            ->assertViewHas('indicadores', fn ($indicadores) => (float) $indicadores[0]['valor'] === 200.0);
        $this->get(route('inicio', ['periodo' => ['30']]))->assertOk()->assertViewHas('periodo', 'hoy');

        $usuario->removeRole('administrador');
        $usuario->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('inventario.operar'));
        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('Agregar producto')
            ->assertDontSee('Nueva venta')
            ->assertDontSee('Ventas registradas')
            ->assertDontSee('Pedidos por confirmar')
            ->assertDontSee('Compras registradas');
    }

    private function contexto(): User
    {
        Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        DB::table('empresas')->insert([
            'id_empresa' => 1, 'nombre' => 'Empresa', 'razon_social' => 'Empresa, C.A.', 'direccion' => 'Caracas',
            'codigo_postal' => '1010', 'poblacion' => 'Caracas', 'provincia' => 'DC', 'nif' => 'J-1',
            'telefono' => '000', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tiendas')->insert($this->tienda(1, 'Principal'));
        DB::table('suscripciones')->insert(['id_tienda' => 1, 'estado' => 'ACTIVA', 'inicia_en' => now()->subDay(), 'vence_en' => now()->addYear(), 'migrada' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('clientes')->insert($this->cliente(1, 1, 'Cliente uno'));
        DB::table('proveedores')->insert(['id_proveedor' => 1, 'id_tienda' => 1, 'nombre_proveedor' => 'Proveedor', 'correo' => 'p@test.test', 'telefono' => '1', 'direccion' => 'C', 'pais' => 'VE', 'ciudad' => 'C', 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('almacenes')->insert(['id_almacen' => 1, 'id_tienda' => 1, 'nombre_almacen' => 'Principal', 'direccion' => 'C', 'codigo_postal' => '1', 'poblacion' => 'C', 'provincia' => 'C', 'telefono' => '1', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('metodos_pagos')->insert(['id_metodo' => 1, 'id_tienda' => 1, 'nombre_metodo' => 'Pago móvil', 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('monedas')->insert(['id_moneda' => 1, 'id_tienda' => 1, 'nombre_moneda' => 'Bolívar', 'abreviatura_moneda' => 'VES', 'simbolo_moneda' => 'Bs.', 'tasa_cambio' => 1, 'es_principal' => true, 'decimales' => 2, 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()]);

        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert(['id_usuario_tienda' => 1, 'id_tienda' => 1, 'id_usuario' => $usuario->id, 'created_at' => now(), 'updated_at' => now()]);

        return $usuario;
    }

    private function tienda(int $id, string $nombre): array
    {
        return ['id_tienda' => $id, 'id_empresa' => 1, 'nombre' => $nombre, 'direccion' => 'Caracas', 'codigo_postal' => '1010', 'poblacion' => 'Caracas', 'provincia' => 'DC', 'telefono' => '000', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()];
    }

    private function cliente(int $id, int $tienda, string $nombre): array
    {
        return ['id_cliente' => $id, 'id_tienda' => $tienda, 'nombre_cliente' => $nombre, 'correo' => "c{$id}@test.test", 'telefono' => '1', 'direccion' => 'C', 'pais' => 'VE', 'ciudad' => 'C', 'activo' => 'SI', 'fecha_nacimiento' => '2000-01-01', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()];
    }

    private function sesion(): array
    {
        return ['tienda_actual' => 1, 'empresa_actual' => 1];
    }
}
