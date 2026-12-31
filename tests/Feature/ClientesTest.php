<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClientesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_store_can_save_customers_with_any_document_offered_by_the_form(): void
    {
        $this->abrirSucursalNueva();
        $this->get(route('clientes.create'))->assertOk()->assertSee('Opciones avanzadas');

        foreach ([13, 2, 11] as $tipoDocumento) {
            $datos = $this->datosCliente($tipoDocumento);
            unset($datos['correo'], $datos['telefono'], $datos['fecha_nacimiento'], $datos['pais'], $datos['ciudad']);

            $this->post(route('clientes.store'), $datos)
                ->assertRedirect(route('clientes.index'))
                ->assertSessionHas('success');
            $this->assertDatabaseHas('clientes', [
                'id_tienda' => 1,
                'id_documento' => (string) $tipoDocumento,
                'dni' => 'DOC-12345-'.$tipoDocumento,
                'correo' => null,
                'telefono' => null,
                'fecha_nacimiento' => null,
                'pais' => null,
                'ciudad' => null,
            ]);
        }

        $id = DB::table('clientes')->where('id_documento', '13')->value('id_cliente');
        $this->get(route('clientes.edit', $id))->assertOk()->assertSee('Opciones avanzadas');
        $this->put(route('clientes.update', $id), [
            'direccion' => 'Nueva dirección fiscal', 'ciudad' => 'Caracas',
        ])->assertRedirect(route('clientes.edit', $id))->assertSessionHas('success');
        $this->put(route('clientes.update', $id), [
            'direccion' => 'Nueva dirección fiscal', 'correo' => 'nuevo@demo.test',
        ])->assertRedirect(route('clientes.edit', $id))->assertSessionHas('success');
        $this->assertDatabaseHas('clientes', [
            'id_cliente' => $id, 'correo' => 'nuevo@demo.test', 'telefono' => null,
            'fecha_nacimiento' => null, 'ciudad' => 'Caracas', 'id_documento' => '13',
        ]);
        $this->put(route('clientes.update', $id), [
            'direccion' => 'Nueva dirección fiscal', 'ciudad' => '', 'correo' => '',
        ])->assertRedirect(route('clientes.edit', $id))->assertSessionHas('success');
        $this->assertDatabaseHas('clientes', ['id_cliente' => $id, 'ciudad' => null, 'correo' => null]);
    }

    public function test_invalid_document_and_birth_date_return_to_the_customer_form(): void
    {
        $this->abrirSucursalNueva();
        $this->from(route('clientes.create'))->post(route('clientes.store'), [
            ...$this->datosCliente(99), 'ciudad' => '', 'fecha_nacimiento' => '2026-02-31',
        ])->assertRedirect(route('clientes.create'))
            ->assertSessionHasErrors(['id_documento', 'fecha_nacimiento'])->assertSessionDoesntHaveErrors('ciudad');
        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_supplier_can_be_saved_and_edited_with_only_required_fields(): void
    {
        $this->abrirSucursalNueva();
        $this->get(route('proveedores.create'))->assertOk()->assertSee('Opciones avanzadas');

        $this->post(route('proveedores.store'), [
            'nombre_proveedor' => 'Proveedor de prueba',
            'tipo' => 'Empresa',
            'id_documento' => 13,
            'dni' => 'J-12345678-9',
            'direccion' => 'Avenida principal',
        ])->assertRedirect(route('proveedores.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('proveedores', [
            'id_tienda' => 1, 'id_documento' => '13', 'nombre_proveedor' => 'Proveedor de prueba',
            'correo' => null, 'telefono' => null, 'pais' => null, 'ciudad' => null,
            'retencion' => null,
        ]);

        $id = DB::table('proveedores')->where('id_tienda', 1)->value('id_proveedor');
        $this->get(route('proveedores.edit', $id))->assertOk()->assertSee('Opciones avanzadas');
        $this->put(route('proveedores.update', $id), [
            'direccion' => 'Nueva dirección fiscal',
            'correo' => 'compras@demo.test',
            'telefono' => '',
            'pais' => '',
            'ciudad' => '',
        ])->assertRedirect(route('proveedores.edit', $id))->assertSessionHas('success');
        $this->assertDatabaseHas('proveedores', [
            'id_proveedor' => $id, 'direccion' => 'Nueva dirección fiscal', 'correo' => 'compras@demo.test',
            'telefono' => null, 'pais' => null, 'ciudad' => null, 'id_serie' => 'A',
        ]);
    }

    private function abrirSucursalNueva(): void
    {
        $usuario = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        $this->actingAs($usuario)->post(route('onboarding.store'), [
            'tipo_negocio' => 'COMERCIO',
            'modo_compras' => 'DIRECTA',
            'nombre_empresa' => 'Comercial Demo',
            'razon_social' => 'Comercial Demo, C.A.',
            'rif' => 'J-12345678-9',
            'nombre_tienda' => 'Sede principal',
            'direccion' => 'Avenida principal',
            'ciudad' => 'Caracas',
            'estado' => 'Distrito Capital',
            'codigo_postal' => '1010',
            'telefono' => '0212-0000000',
            'correo' => 'admin@demo.test',
        ])->assertRedirect(route('inicio'));

        $this->assertFalse(DB::table('fiscal')->where('id_tienda', 1)->exists());
    }

    private function datosCliente(int $tipoDocumento): array
    {
        return [
            'nombre_cliente' => 'Cliente de prueba '.$tipoDocumento,
            'dni' => 'DOC-12345-'.$tipoDocumento,
            'correo' => 'cliente'.$tipoDocumento.'@demo.test',
            'telefono' => '0412-0000000',
            'direccion' => 'Avenida principal',
            'fecha_nacimiento' => '1990-06-20',
            'pais' => 'Venezuela',
            'ciudad' => 'Caracas',
            'tipo' => 'Persona Fisica',
            'id_documento' => (string) $tipoDocumento,
        ];
    }
}
