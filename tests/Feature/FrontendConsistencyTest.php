<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_forms_render_with_the_shared_administrative_design(): void
    {
        $usuario = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);

        $this->actingAs($usuario)->post(route('onboarding.store'), [
            'tipo_negocio' => 'COMERCIO',
            'modo_compras' => 'DIRECTA',
            'nombre_empresa' => 'Comercial Visual',
            'razon_social' => 'Comercial Visual, C.A.',
            'rif' => 'J-12345678-9',
            'nombre_tienda' => 'Sede principal',
            'direccion' => 'Avenida principal',
            'ciudad' => 'Caracas',
            'estado' => 'Distrito Capital',
            'codigo_postal' => '1010',
            'telefono' => '0212-0000000',
            'correo' => 'admin@visual.test',
        ])->assertRedirect(route('inicio'));

        $session = ['tienda_actual' => '1', 'empresa_actual' => 1];

        $this->actingAs($usuario)->withSession($session)
            ->get(route('categorias.create'))
            ->assertOk()
            ->assertSee('Nueva categoría')
            ->assertSee('rocco-simple-form', false);

        $this->actingAs($usuario)->withSession($session)
            ->get(route('unidades.create'))
            ->assertOk()
            ->assertSee('Nueva unidad')
            ->assertSee('rocco-simple-form', false);

        $this->actingAs($usuario)->withSession($session)
            ->get(route('impuestos.create'))
            ->assertOk()
            ->assertSee('Nuevo impuesto');

        $this->actingAs($usuario)->withSession($session)
            ->get(route('metodos_pagos.create'))
            ->assertOk()
            ->assertSee('Nuevo método de pago');

        $this->actingAs($usuario)->withSession($session)
            ->get(route('tarifas.create'))
            ->assertOk()
            ->assertSee('Nueva tarifa');

        $this->actingAs($usuario)->withSession($session)
            ->get(route('categorias.index'))
            ->assertOk()
            ->assertDontSee('padding: 1px !important', false);
    }

    public function test_product_form_resolves_default_and_inline_catalogs_and_taxes_are_readable(): void
    {
        $usuario = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        $this->actingAs($usuario)->post(route('onboarding.store'), [
            'tipo_negocio' => 'COMERCIO',
            'modo_compras' => 'DIRECTA',
            'nombre_empresa' => 'Empresa Catálogo', 'razon_social' => 'Empresa Catálogo, C.A.',
            'rif' => 'J-12345678-9', 'nombre_tienda' => 'Sede Demo', 'direccion' => 'Avenida principal',
            'ciudad' => 'Caracas', 'estado' => 'Distrito Capital', 'telefono' => '0212-0000000',
        ])->assertRedirect(route('inicio'));

        $iva = DB::table('impuestos')->where('id_tienda', 1)->where('porcentaje', 16)->value('id_impuesto');
        $this->assertDatabaseHas('impuestos', ['id_tienda' => 1, 'nombre_impuesto' => 'IVA reducido', 'porcentaje' => 8]);
        $this->assertDatabaseHas('impuestos', ['id_tienda' => 1, 'nombre_impuesto' => 'Exento de IVA', 'porcentaje' => 0]);
        $this->get(route('articulos.create'))->assertOk()
            ->assertSee('Crear categoría…')->assertSee('Crear unidad…')->assertSee('Calcular precio por ganancia');

        $producto = [
            'nombre_articulo' => 'Producto rápido', 'descripcion_articulo' => 'Descripción de prueba',
            'id_categoria' => 0, 'id_unidad' => 0, 'id_iva' => $iva,
            'precio_compra' => 100, 'precio' => 130, 'precio_mayor' => 120, 'activo' => 'on',
        ];
        $this->post(route('articulos.store'), $producto)->assertRedirect(route('articulos.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('categorias', ['id_tienda' => 1, 'nombre_categoria' => 'General']);
        $this->assertDatabaseHas('unidades', ['id_tienda' => 1, 'nombre_unidad' => 'Unidad']);
        $this->assertDatabaseHas('articulos', ['id_tienda' => 1, 'tipo_iva' => $iva, 'precio' => 130, 'tarifa_distribuidor' => 120]);
        $idProducto = DB::table('articulos')->where('id_tienda', 1)->value('id_articulo');
        $this->get(route('articulos.edit', $idProducto))->assertOk()->assertSee('Calcular precio por ganancia');

        $clasificacion = [
            ...$producto, 'id_categoria' => 'nueva', 'id_unidad' => 'nueva',
            'categoria_nueva' => 'Bebidas', 'unidad_nueva' => 'Caja', 'unidad_abreviatura' => 'cj',
        ];
        $this->put(route('articulos.update', $idProducto), $clasificacion)->assertRedirect()->assertSessionHas('success');
        $this->post(route('articulos.store'), [...$clasificacion, 'nombre_articulo' => 'Segundo producto', 'categoria_nueva' => 'BEBIDAS'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseCount('categorias', 2);
        $this->assertDatabaseCount('unidades', 2);
        $this->assertDatabaseHas('unidades', ['id_tienda' => 1, 'nombre_unidad' => 'Caja', 'abreviatura_unidad' => 'cj']);

        $usuario->removeRole('administrador');
        $this->actingAs($usuario->fresh())->get(route('impuestos.index'))->assertOk()
            ->assertSee('IVA general')->assertSee('IVA reducido')->assertSee('Exento de IVA')->assertDontSee('Nuevo impuesto');
        $this->get(route('impuestos.create'))->assertForbidden();
    }
}
