<?php

namespace Tests\Feature;

use App\Models\CajaChica;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class CajaChicaTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_fund_with_an_auditable_opening_balance(): void
    {
        $usuario = $this->crearContexto();

        $respuesta = $this->actingAs($usuario)
            ->withSession(['tienda_actual' => 1, 'empresa_actual' => 1])
            ->post(route('caja-chica.store'), [
                'nombre' => 'Gastos administrativos',
                'saldo_inicial' => 500,
                'limite_egreso' => 100,
            ]);

        $caja = CajaChica::query()->firstOrFail();
        $respuesta->assertRedirect(route('caja-chica.show', $caja));
        $this->assertDatabaseHas('cajas_chicas', [
            'id' => $caja->id,
            'id_empresa' => 1,
            'id_tienda' => 1,
            'saldo_actual' => 500,
        ]);
        $this->assertDatabaseHas('movimientos_caja_chica', [
            'caja_chica_id' => $caja->id,
            'tipo' => 'APERTURA',
            'monto' => 500,
            'saldo_nuevo' => 500,
        ]);
    }

    public function test_registers_expenses_and_does_not_allow_a_negative_balance(): void
    {
        $usuario = $this->crearContexto();
        $caja = CajaChica::query()->create([
            'id_empresa' => 1,
            'id_tienda' => 1,
            'nombre' => 'Caja principal',
            'moneda' => 'VES',
            'saldo_actual' => 200,
            'activa' => true,
            'creado_por' => $usuario->id,
        ]);

        $respuestaSinFondos = $this->actingAs($usuario)
            ->withSession(['tienda_actual' => 1, 'empresa_actual' => 1])
            ->post(route('caja-chica.movimientos.store', $caja), [
                'tipo' => 'EGRESO',
                'concepto' => 'Material de oficina',
                'monto' => 50,
                'fecha' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('caja-chica.show', $caja));

        $this->assertDatabaseHas('cajas_chicas', ['id' => $caja->id, 'saldo_actual' => 150]);
        $this->assertDatabaseHas('movimientos_caja_chica', [
            'caja_chica_id' => $caja->id,
            'tipo' => 'EGRESO',
            'saldo_anterior' => 200,
            'saldo_nuevo' => 150,
        ]);

        $this->actingAs($usuario)
            ->withSession(['tienda_actual' => 1, 'empresa_actual' => 1])
            ->post(route('caja-chica.movimientos.store', $caja), [
                'tipo' => 'EGRESO',
                'concepto' => 'Gasto sin fondos',
                'monto' => 151,
                'fecha' => now()->format('Y-m-d H:i:s'),
            ]);

        $respuestaSinFondos
            ->assertRedirect()
            ->assertSessionHasErrors('monto');

        $this->assertDatabaseHas('cajas_chicas', ['id' => $caja->id, 'saldo_actual' => 150]);
        $this->assertDatabaseCount('movimientos_caja_chica', 1);
    }

    public function test_a_fund_from_another_store_is_not_visible(): void
    {
        $usuario = $this->crearContexto();
        DB::table('tiendas')->insert($this->datosTienda(2, 'Otra tienda'));
        $caja = CajaChica::query()->create([
            'id_empresa' => 1,
            'id_tienda' => 2,
            'nombre' => 'Caja ajena',
            'moneda' => 'VES',
            'saldo_actual' => 100,
            'activa' => true,
            'creado_por' => $usuario->id,
        ]);

        $this->actingAs($usuario)
            ->withSession(['tienda_actual' => 1, 'empresa_actual' => 1])
            ->get(route('caja-chica.show', $caja))
            ->assertNotFound();
    }

    private function crearContexto(): User
    {
        Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        DB::table('empresas')->insert([
            'id_empresa' => 1,
            'nombre' => 'Empresa de prueba',
            'razon_social' => 'Empresa de prueba, C.A.',
            'direccion' => 'Dirección',
            'codigo_postal' => '0000',
            'poblacion' => 'Caracas',
            'provincia' => 'Distrito Capital',
            'nif' => 'J-00000000-0',
            'telefono' => '000',
            'fecha_creacion' => now(),
            'creado_por' => 'test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tiendas')->insert($this->datosTienda(1, 'Tienda principal'));
        DB::table('suscripciones')->insert([
            'id_tienda' => 1,
            'estado' => 'ACTIVA',
            'inicia_en' => now()->subDay(),
            'vence_en' => now()->addYear(),
            'migrada' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $usuario = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $usuario->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1,
            'id_tienda' => 1,
            'id_usuario' => $usuario->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $usuario;
    }

    private function datosTienda(int $id, string $nombre): array
    {
        return [
            'id_tienda' => $id,
            'id_empresa' => 1,
            'nombre' => $nombre,
            'direccion' => 'Dirección',
            'codigo_postal' => '0000',
            'poblacion' => 'Caracas',
            'provincia' => 'Distrito Capital',
            'telefono' => '000',
            'fecha_creacion' => now(),
            'creado_por' => 'test',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
