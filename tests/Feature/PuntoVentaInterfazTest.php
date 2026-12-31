<?php

namespace Tests\Feature;

use App\Models\{ConfiguracionOperativa, Metodos_PagosModel, RestauranteMesa, User};
use App\Services\CrearEmpresaInicial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PuntoVentaInterfazTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() === 'sqlite') DB::getPdo()->sqliteCreateFunction('CONCAT', fn (...$partes) => implode('', $partes));
        $this->admin = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        $this->crearEmpresa($this->admin);
        $this->actingAs($this->admin->fresh())->withSession(['empresa_actual' => 1, 'tienda_actual' => 1]);
    }

    private function crearEmpresa(User $usuario)
    {
        return app(CrearEmpresaInicial::class)->ejecutar($usuario, ['nombre_empresa' => 'Comercio', 'razon_social' => 'Comercio',
            'rif' => 'J-12345678-'.$usuario->id, 'direccion' => 'Caracas', 'ciudad' => 'Caracas', 'estado' => 'DC', 'telefono' => '04140000000']);
    }

    public function test_comercio_y_mesa_comparten_diseno_y_cobro_claro(): void
    {
        $this->get(route('punto.index'))->assertOk()->assertSee('rocco-pos-header--compact')
            ->assertSee('rocco-pos-page--compact')->assertSee('Confirmar cobro')->assertSee('No hay métodos de pago activos en esta sucursal.')
            ->assertDontSee('Venta a crédito')->assertDontSee('IGTF / cobro')->assertDontSee('Nombre Cliente')
            ->assertDontSee('verifyUserModal')->assertDontSee('verified_flag')->assertDontSee('verify_password');
        ConfiguracionOperativa::where('id_empresa', 1)->update(['modo_ventas' => 'RESTAURANTE']);
        $this->get(route('punto.index'))->assertRedirect(route('restaurante.index'));
        $this->get(route('punto.index', ['modo' => 'mostrador']))->assertOk()->assertSee('rocco-pos-header--compact')->assertSee('Confirmar cobro');
        $mesa = RestauranteMesa::create(['id_tienda' => 1, 'nombre' => 'Mesa 1', 'zona' => 'Salón', 'capacidad' => 4]);
        $this->post(route('restaurante.abrir', $mesa), ['cliente_modo' => 'OCASIONAL', 'cliente_nombre' => 'Ana', 'id_almacen' => 1, 'comensales' => 2])->assertSessionHasNoErrors();
        $this->get(route('punto.index', ['cuenta_mesa' => $mesa->fresh()->cuenta_abierta_id]))->assertOk()
            ->assertSee('rocco-pos-header--compact')->assertSee('Cobrar Mesa 1')->assertSee('Confirmar cobro')->assertSee('Ana · Sin registrar')
            ->assertDontSee('verifyUserModal')->assertDontSee('verified_flag')->assertDontSee('verify_password');
    }

    public function test_actualizar_metodos_solo_trae_activos_de_sucursal_actual(): void
    {
        foreach ([1 => ['EFECTIVO LOCAL', 'SI'], 2 => ['DESACTIVADO', 'NO']] as $id => [$nombre, $activo]) {
            Metodos_PagosModel::create(['id_metodo' => $id, 'id_tienda' => 1, 'nombre_metodo' => $nombre, 'activo' => $activo, 'fecha_creacion' => now(), 'creado_por' => $this->admin->id]);
        }
        $otro = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']); $tienda = $this->crearEmpresa($otro);
        Metodos_PagosModel::create(['id_metodo' => 3, 'id_tienda' => $tienda->id_tienda, 'nombre_metodo' => 'AJENO', 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => $otro->id]);
        $this->getJson(route('punto.metodos-cobro'))->assertOk()->assertJsonPath('igtf', 0)
            ->assertSee('EFECTIVO LOCAL')->assertDontSee('DESACTIVADO')->assertDontSee('AJENO');
        $this->assertDatabaseCount('metodos_pagos', 3);
    }
}
