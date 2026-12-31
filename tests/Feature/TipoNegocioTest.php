<?php

namespace Tests\Feature;

use App\Models\{ConfiguracionOperativa, RestauranteMesa, User, VentaEnEspera};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TipoNegocioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() === 'sqlite') DB::getPdo()->sqliteCreateFunction('CONCAT', fn (...$partes) => implode('', $partes));
    }

    private function empresa(string $tipo): User
    {
        $usuario = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        $this->actingAs($usuario)->post(route('onboarding.store'), [
            'tipo_negocio' => $tipo, 'modo_compras' => 'DIRECTA',
            'nombre_empresa' => 'Negocio de prueba', 'razon_social' => 'Negocio', 'rif' => 'J-12345678-9',
            'nombre_tienda' => 'Sede principal', 'direccion' => 'Caracas', 'ciudad' => 'Caracas',
            'estado' => 'Distrito Capital', 'telefono' => '04141234567',
        ])->assertSessionHasNoErrors()->assertRedirect(route('inicio'));
        $usuario = $usuario->fresh();
        $this->actingAs($usuario);
        return $usuario;
    }

    public static function tipos(): array
    {
        return [['COMERCIO', 'POS'], ['RESTAURANTE', 'RESTAURANTE']];
    }

    #[DataProvider('tipos')]
    public function test_eleccion_inicial_configura_empresa_y_menu(string $tipo, string $modo): void
    {
        $this->get(route('registro-empresa.create'))->assertOk()->assertSee('¿Qué tipo de negocio tienes?')
            ->assertSee('Local comercial')->assertSee('Restaurante');
        $usuario = $this->empresa($tipo);
        $this->assertDatabaseHas('configuraciones_operativas', ['id_empresa' => $usuario->id_empresa, 'modo_ventas' => $modo]);
        $inicio = $this->get(route('inicio'))->assertOk();
        foreach (['restaurante.index', 'restaurante.cocina'] as $ruta) {
            $enlace = 'href="'.route($ruta).'"';
            if ($tipo === 'RESTAURANTE') $inicio->assertSee($enlace, false);
            else $inicio->assertDontSee($enlace, false);
        }
        if ($tipo === 'RESTAURANTE') $this->get(route('punto.index'))->assertRedirect(route('restaurante.index'));
        else $this->get(route('punto.index'))->assertOk();
        $this->get(route('punto.index', ['modo' => 'mostrador']))->assertOk();
    }

    public function test_local_no_abre_mesas_ni_cocina_por_url_directa(): void
    {
        $this->empresa('COMERCIO');
        $this->get(route('restaurante.index'))->assertForbidden();
        $this->get(route('restaurante.cocina'))->assertForbidden();
        $this->postJson(route('restaurante.mesas.store'), ['nombre' => 'Mesa indebida', 'zona' => 'Salón', 'capacidad' => 4])->assertForbidden();
        $this->assertDatabaseCount('restaurante_mesas', 0);
    }

    public function test_cambio_de_tipo_no_oculta_cuentas_abiertas_y_conserva_datos(): void
    {
        $this->empresa('COMERCIO');
        $this->put(route('configuracion-operativa.update'), ['tipo_negocio' => 'RESTAURANTE', 'modo_compras' => 'COMPLETA'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('configuraciones_operativas', ['id_empresa' => 1, 'modo_ventas' => 'RESTAURANTE', 'modo_compras' => 'COMPLETA']);
        $mesa = RestauranteMesa::create(['id_tienda' => 1, 'nombre' => 'Mesa 1', 'zona' => 'Salón', 'capacidad' => 4]);
        $this->post(route('restaurante.abrir', $mesa), ['cliente_modo' => 'OCASIONAL', 'cliente_nombre' => 'María', 'id_almacen' => 1, 'comensales' => 2])->assertSessionHasNoErrors();
        $this->put(route('configuracion-operativa.update'), ['tipo_negocio' => 'COMERCIO', 'modo_ventas' => 'POS', 'modo_compras' => 'COMPLETA'])->assertSessionHasErrors('modo_ventas');
        $this->assertTrue(ConfiguracionOperativa::paraEmpresa(1)->esRestaurante());
        $cuenta = VentaEnEspera::findOrFail($mesa->fresh()->cuenta_abierta_id);
        $this->post(route('restaurante.cancelar', $cuenta), ['version' => $cuenta->version])->assertSessionHasNoErrors();
        $this->put(route('configuracion-operativa.update'), ['tipo_negocio' => 'COMERCIO', 'modo_ventas' => 'PEDIDO', 'modo_compras' => 'COMPLETA'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('configuraciones_operativas', ['id_empresa' => 1, 'modo_ventas' => 'PEDIDO', 'modo_compras' => 'COMPLETA']);
        $this->assertDatabaseHas('restaurante_mesas', ['id' => $mesa->id]);
        $this->assertDatabaseHas('ventas_en_espera', ['id' => $cuenta->id, 'estado' => 'CANCELADA']);
        $this->get(route('inicio'))->assertOk()->assertDontSee('href="'.route('restaurante.index').'"', false);
    }

    public function test_empleado_hereda_tipo_y_no_puede_cambiarlo(): void
    {
        $usuario = $this->empresa('COMERCIO');
        $usuario->syncRoles([]);
        $usuario->forceFill(['permisos_operativos' => ['ventas' => ['ver', 'crear', 'editar']]])->save();
        $this->actingAs($usuario->fresh());
        $this->get(route('inicio'))->assertOk()->assertDontSee('href="'.route('restaurante.cocina').'"', false);
        $this->putJson(route('configuracion-operativa.update'), ['tipo_negocio' => 'RESTAURANTE', 'modo_compras' => 'DIRECTA'])->assertForbidden();
        $this->get(route('restaurante.index'))->assertForbidden();
        $this->assertSame('COMERCIO', ConfiguracionOperativa::paraEmpresa(1)->tipoNegocio());
    }

    public function test_rechaza_tipo_desconocido_sin_cambiar_la_empresa(): void
    {
        $this->empresa('COMERCIO');
        $this->putJson(route('configuracion-operativa.update'), ['tipo_negocio' => 'OTRO', 'modo_ventas' => 'POS', 'modo_compras' => 'DIRECTA'])->assertUnprocessable()->assertJsonValidationErrors('tipo_negocio');
        $this->assertFalse(ConfiguracionOperativa::paraEmpresa(1)->esRestaurante());
    }

    public function test_cada_empresa_mantiene_su_tipo_al_cambiar_de_sucursal(): void
    {
        $usuario = $this->empresa('COMERCIO');
        $restaurante = app(\App\Services\CrearEmpresaInicial::class)->ejecutar($usuario, [
            'tipo_negocio' => 'RESTAURANTE', 'nombre_empresa' => 'Otro restaurante', 'razon_social' => 'Otro',
            'rif' => 'J-87654321-0', 'nombre_tienda' => 'Restaurante', 'direccion' => 'Valencia',
            'ciudad' => 'Valencia', 'estado' => 'Carabobo', 'telefono' => '04140000000',
        ]);
        $this->actingAs($usuario->fresh())->withSession(['empresa_actual' => $restaurante->id_empresa, 'tienda_actual' => $restaurante->id_tienda]);
        $this->get(route('inicio'))->assertOk()->assertSee('href="'.route('restaurante.index').'"', false);
        $this->withSession(['empresa_actual' => 1, 'tienda_actual' => 1]);
        $this->get(route('inicio'))->assertOk()->assertDontSee('href="'.route('restaurante.index').'"', false);
        $this->get(route('restaurante.cocina'))->assertForbidden();
        $this->assertSame('COMERCIO', ConfiguracionOperativa::paraEmpresa(1)->tipoNegocio());
        $this->assertSame('RESTAURANTE', ConfiguracionOperativa::paraEmpresa($restaurante->id_empresa)->tipoNegocio());
    }
}
